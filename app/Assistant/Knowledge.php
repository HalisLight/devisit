<?php
declare(strict_types=1);

namespace App\Assistant;

/**
 * An author's knowledge as a small graph (concepts, relations, his stance/experience/level/gaps).
 * A few hundred concepts fit into the prompt whole and stay readable and correctable by hand.
 */
final class Knowledge
{
    public const KINDS = ['topic', 'regulation', 'standard', 'technology', 'market', 'organisation'];
    public const LEVELS = ['unknown', 'heard of it', 'knows it well', 'expert'];

    public static function node(string $name, string $kind = 'topic', ?string $summary = null): array
    {
        $clean = trim($name);
        $found = Db::one('SELECT * FROM ax_kg_nodes WHERE author = :a AND LOWER(name) = LOWER(:n)', ['a' => Author::key(), 'n' => $clean]);
        if ($found) {
            if ($summary && !$found['summary']) {
                Db::update('ax_kg_nodes', ['summary' => $summary], 'id = :id', ['id' => (int) $found['id']]);
            }
            return $found;
        }
        $id = Db::insert('ax_kg_nodes', ['author' => Author::key(), 'name' => mb_substr($clean, 0, 180), 'kind' => in_array($kind, self::KINDS, true) ? $kind : 'topic', 'summary' => $summary]);
        return Db::one('SELECT * FROM ax_kg_nodes WHERE id = :id', ['id' => $id]);
    }

    public static function link(string $from, string $to, string $relation): void
    {
        $a = Db::one('SELECT id FROM ax_kg_nodes WHERE author = :a AND LOWER(name) = LOWER(:n)', ['a' => Author::key(), 'n' => trim($from)]);
        $b = Db::one('SELECT id FROM ax_kg_nodes WHERE author = :a AND LOWER(name) = LOWER(:n)', ['a' => Author::key(), 'n' => trim($to)]);
        if (!$a || !$b || $a['id'] === $b['id']) {
            return;
        }
        $rel = mb_substr($relation, 0, 120);
        $exists = Db::value('SELECT 1 FROM ax_kg_edges WHERE from_id = :a AND to_id = :b AND relation = :r', ['a' => (int) $a['id'], 'b' => (int) $b['id'], 'r' => $rel]);
        if (!$exists) {
            Db::insert('ax_kg_edges', ['from_id' => (int) $a['id'], 'to_id' => (int) $b['id'], 'relation' => $rel]);
        }
    }

    /** Compact text rendering for prompts, stable order. */
    public static function forPrompt(): string
    {
        $nodes = Db::all('SELECT * FROM ax_kg_nodes WHERE author = :a ORDER BY name', ['a' => Author::key()]);
        if (!$nodes) {
            return '';
        }
        $levels = [];
        $facts = [];
        foreach (Db::all('SELECT k.* FROM ax_knowledge k JOIN ax_kg_nodes n ON n.id = k.node_id WHERE n.author = :a ORDER BY k.id', ['a' => Author::key()]) as $e) {
            if ($e['kind'] === 'level') {
                $levels[$e['node_id']] = (int) $e['level'];
                continue;
            }
            $label = ['stance' => 'Stance', 'experience' => 'Experience', 'gap' => 'Gap'][$e['kind']] ?? $e['kind'];
            $facts[$e['node_id']][] = "{$label}: {$e['content']}";
        }
        $out = [];
        foreach ($nodes as $n) {
            $lvl = $levels[$n['id']] ?? null;
            $out[] = "- {$n['name']} [{$n['kind']}" . ($lvl !== null ? ', ' . self::LEVELS[$lvl] : '') . ']';
            foreach (array_slice($facts[$n['id']] ?? [], -4) as $f) {
                $out[] = '    ' . $f;
            }
        }
        return implode("\n", $out);
    }

    /** Turn something the author said or approved into graph entries. Only what the text supports. */
    public static function extract(string $text, string $context, string $source, ?int $sourceRef = null): void
    {
        $known = array_column(Db::all('SELECT name FROM ax_kg_nodes WHERE author = :a ORDER BY name', ['a' => Author::key()]), 'name');
        $me = Author::current();
        $first = $me['first'];
        $schema = Ai::obj([
            'nodes' => Ai::arr(Ai::obj([
                'name' => Ai::str('Canonical name, e.g. "eIDAS 2.0", "EUDI Wallet", "PKI", "Digital sovereignty", "Kenya"'),
                'kind' => Ai::enum(self::KINDS),
                'summary' => Ai::str('One neutral sentence: what it is'),
            ])),
            'relations' => Ai::arr(Ai::obj(['from' => Ai::str(), 'to' => Ai::str(), 'relation' => Ai::str()])),
            'facts' => Ai::arr(Ai::obj([
                'node' => Ai::str(),
                'kind' => Ai::enum(['stance', 'experience', 'level', 'gap']),
                'content' => Ai::str("What {$first} thinks / experienced / does not know, third person, brief"),
                'level' => ['type' => ['integer', 'null'], 'description' => '0-3, only for kind=level'],
            ])),
        ]);
        $r = Ai::ask(
            "You maintain a knowledge graph about {$me['name']} ({$me['role']}). Extract only what the text supports.",
            implode("\n\n", array_filter([
                "Context: {$context}",
                "Text by/about {$first}:\n\"\"\"{$text}\"\"\"",
                $known ? "Existing nodes (reuse names when meant):\n" . implode(', ', $known) : '',
                "Extract the concepts mentioned, their relations and {$first}'s relation to them (stance, experience, level 0-3, knowledge gap). An unsure 'no idea' is a gap, not a stance.",
            ])),
            $schema,
            'medium',
            8000
        );
        foreach ($r['nodes'] as $n) {
            self::node($n['name'], $n['kind'], $n['summary']);
        }
        foreach ($r['relations'] as $rel) {
            self::link($rel['from'], $rel['to'], $rel['relation']);
        }
        foreach ($r['facts'] as $f) {
            $node = self::node($f['node']);
            Db::insert('ax_knowledge', [
                'node_id' => (int) $node['id'], 'kind' => $f['kind'], 'content' => $f['content'],
                'level' => $f['kind'] === 'level' && $f['level'] !== null ? max(0, min(3, (int) $f['level'])) : null,
                'source' => $source, 'source_ref' => $sourceRef, 'created_at' => Db::now(),
            ]);
        }
    }

    public static function stats(): array
    {
        return [
            'nodes' => (int) Db::value('SELECT COUNT(*) FROM ax_kg_nodes WHERE author = :a', ['a' => Author::key()]),
            'facts' => (int) Db::value('SELECT COUNT(*) FROM ax_knowledge k JOIN ax_kg_nodes n ON n.id = k.node_id WHERE n.author = :a', ['a' => Author::key()]),
        ];
    }
}
