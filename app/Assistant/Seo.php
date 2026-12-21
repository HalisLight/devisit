<?php
declare(strict_types=1);

namespace App\Assistant;

/**
 * Keyword ownership: every search cluster belongs to exactly one URL, so new articles never
 * compete with existing ones. Clusters are built from a Google Search Console export
 * (Queries.csv) with `php database/assistant_cli.php seo-import <Queries.csv>`.
 *
 * action: enrich (owner ranks on page 3-7, add what the searches ask for) | new (no page covers it)
 *         | update (content outdated) | keep (fine, leave alone)
 */
final class Seo
{
    public static function clusters(bool $onlyOpen = false): array
    {
        $rows = Db::all('SELECT * FROM ax_seo_clusters ORDER BY id');
        foreach ($rows as &$r) {
            $r['queries'] = json_decode((string) $r['queries'], true) ?: [];
        }
        unset($r);
        return $onlyOpen ? array_values(array_filter($rows, static fn ($c) => $c['action'] !== 'keep')) : $rows;
    }

    public static function find(string $id): ?array
    {
        foreach (self::clusters() as $c) {
            if ($c['id'] === $id) {
                return $c;
            }
        }
        return null;
    }

    public static function impressions(array $c): int
    {
        return array_sum(array_map(static fn ($q) => (int) ($q['impressions'] ?? 0), $c['queries']));
    }

    /** Which URL owns which search intent, for prompts. */
    public static function mapForPrompt(): string
    {
        $out = [];
        foreach (self::clusters() as $c) {
            $out[] = "- {$c['intent']} -> " . ($c['owner'] ? "/aktuelles/{$c['owner']}" : '(no article yet)') . '; queries: ' . (implode(', ', array_column($c['queries'], 'q')) ?: '-');
        }
        return $out ? implode("\n", $out) : '(no Search Console data yet)';
    }

    /**
     * Build clusters from a Search Console "Queries" CSV (columns: query, clicks, impressions, CTR, position).
     * Brand searches are dropped; the AI groups the rest by intent and assigns an owner.
     */
    public static function import(string $csvPath): int
    {
        $fh = fopen($csvPath, 'r');
        if (!$fh) {
            throw new \RuntimeException("Cannot read {$csvPath}");
        }
        fgetcsv($fh);
        $queries = [];
        while (($row = fgetcsv($fh)) !== false) {
            if (count($row) < 5 || preg_match('/mental\s*x|mousa|wolfermann/i', $row[0])) {
                continue;
            }
            $queries[] = ['q' => $row[0], 'impressions' => (int) str_replace([',', '.'], '', $row[2]), 'position' => (float) str_replace(',', '.', $row[4])];
        }
        fclose($fh);
        if (!$queries) {
            return 0;
        }
        usort($queries, static fn ($a, $b) => $b['impressions'] <=> $a['impressions']);
        $queries = array_slice($queries, 0, 300);
        $articles = Voice::existingArticles();

        $r = Ai::ask(Voice::context(), implode("\n\n", [
            'Group these Google Search Console queries for devisit.de by search intent into keyword clusters. Every cluster gets exactly one owner: the slug of an existing article that should answer it, or null if a new article is needed. No two clusters may compete for the same main term.',
            "Existing articles (slug: title):\n" . implode("\n", array_map(static fn ($a) => "- {$a['slug']}: {$a['title']}", $articles)),
            "Queries (impressions, avg. position):\n" . implode("\n", array_map(static fn ($q) => "- {$q['q']} ({$q['impressions']}, {$q['position']})", $queries)),
            'action: enrich if the owner ranks beyond page 1 and could answer the intent better; new if no article covers it; update if content is outdated; keep if fine. Ignore clusters with negligible demand. brief: what exactly to add or write, in 1-3 sentences.',
        ]), Ai::obj([
            'clusters' => Ai::arr(Ai::obj([
                'id' => Ai::str('short kebab-case id'),
                'owner' => ['type' => ['string', 'null']],
                'intent' => Ai::str(),
                'queries' => Ai::arr(Ai::str(), 'exact query strings from the list'),
                'action' => Ai::enum(['enrich', 'new', 'update', 'keep']),
                'brief' => Ai::str(),
            ])),
        ]), 'high', 16000);

        $byQ = [];
        foreach ($queries as $q) {
            $byQ[$q['q']] = $q;
        }
        $slugs = array_column($articles, 'slug');
        Db::run('DELETE FROM ax_seo_clusters');
        foreach ($r['clusters'] as $c) {
            $qs = array_values(array_filter(array_map(static fn ($q) => $byQ[$q] ?? null, $c['queries'])));
            Db::insert('ax_seo_clusters', [
                'id' => substr(preg_replace('/[^a-z0-9-]+/', '-', strtolower($c['id'])), 0, 60),
                'owner' => in_array($c['owner'], $slugs, true) ? $c['owner'] : null,
                'intent' => $c['intent'],
                'queries' => json_encode($qs, JSON_UNESCAPED_UNICODE),
                'action' => $c['action'],
                'brief' => $c['brief'],
                'updated_at' => Db::now(),
            ]);
        }
        return count($r['clusters']);
    }
}
