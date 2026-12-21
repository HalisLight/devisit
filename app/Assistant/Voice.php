<?php
declare(strict_types=1);

namespace App\Assistant;

/**
 * The stable "who is the author" context shared by every writing call: own published texts,
 * the distilled profile, the interview and the knowledge graph. Per author.
 */
final class Voice
{
    public static function profile(): array
    {
        $out = [];
        foreach (Db::all('SELECT k, v FROM ax_profile WHERE author = :a', ['a' => Author::key()]) as $r) {
            $out[$r['k']] = $r['v'];
        }
        return $out;
    }

    public static function saveProfile(array $values): void
    {
        foreach ($values as $k => $v) {
            $p = ['a' => Author::key(), 'k' => $k];
            if (Db::value('SELECT k FROM ax_profile WHERE author = :a AND k = :k', $p) !== null) {
                Db::run('UPDATE ax_profile SET v = :v, updated_at = :t WHERE author = :a AND k = :k', $p + ['v' => $v, 't' => Db::now()]);
            } else {
                Db::insert('ax_profile', ['author' => Author::key(), 'k' => $k, 'v' => $v, 'updated_at' => Db::now()]);
            }
        }
    }

    /** Own texts (LinkedIn posts, articles), newest first: the reference for the voice. */
    public static function samples(int $maxChars = 30000): string
    {
        $out = [];
        $len = 0;
        foreach (Db::all('SELECT * FROM ax_samples WHERE author = :a ORDER BY id DESC', ['a' => Author::key()]) as $s) {
            $block = '<sample source="' . $s['source'] . '"' . ($s['title'] ? ' title="' . str_replace('"', "'", $s['title']) . '"' : '') . ($s['published_label'] ? ' date="' . $s['published_label'] . '"' : '') . ">\n" . trim($s['body']) . "\n</sample>";
            if ($len + strlen($block) > $maxChars) {
                break;
            }
            $out[] = $block;
            $len += strlen($block);
        }
        return implode("\n\n", $out);
    }

    public static function addSample(string $source, string $body, ?string $title = null, ?string $url = null, ?string $label = null): bool
    {
        $hash = sha1(Author::key() . '|' . ($url ?: $body));
        if (Db::value('SELECT id FROM ax_samples WHERE hash = :h', ['h' => $hash])) {
            return false;
        }
        Db::insert('ax_samples', ['author' => Author::key(), 'source' => $source, 'title' => $title, 'url' => $url, 'hash' => $hash, 'body' => $body, 'published_label' => $label, 'created_at' => Db::now()]);
        return true;
    }

    /** All published DeVisIT articles, so drafts do not repeat them and can link to them. */
    public static function existingArticles(): array
    {
        return Db::all("SELECT id, slug, title, excerpt, author_name_override FROM posts WHERE locale = 'de' AND status = 'published' ORDER BY published_at DESC");
    }

    private static function interviewTranscript(): string
    {
        $rows = Db::all('SELECT question, answer FROM ax_interview WHERE author = :a AND answer IS NOT NULL ORDER BY id', ['a' => Author::key()]);
        return implode("\n\n", array_map(static fn ($r) => "Q: {$r['question']}\nA: {$r['answer']}", $rows));
    }

    public static function context(): string
    {
        $me = Author::current();
        $f = $me['first'];
        $p = self::profile();
        return implode("\n\n", array_filter([
            "You write on behalf of {$me['name']} ({$me['role']}) for the news section (\"Aktuelles\") of devisit.de, the website of DeVisIT Consulting & Solutions GmbH in Dortmund: holistic consulting for the digital transformation of German mid-sized companies (strategy, operations, organisation, processes, people, technology).",
            'Language: every article text (title, excerpt, meta texts, body, category, LinkedIn post) is written in German, in natural business German addressing readers formally with "Sie". Instructions and questions to you may come in German or English.',
            "{$f}: {$me['context']}",
            "Readers: {$me['readers']}.",
            'Rules: no client names or confidential project details unless they are public; never invent figures, studies, quotes, client results or rankings; no statements on behalf of partners beyond what is public; no political positions on governments; no emojis or decorative symbols in article text.',
            !empty($p['positioning']) ? "<positioning>\n{$p['positioning']}\n</positioning>" : '',
            !empty($p['style_guide']) ? "<style_rules>\n{$p['style_guide']}\n</style_rules>" : '',
            !empty($p['pillars']) ? "<topic_pillars>\n{$p['pillars']}\n</topic_pillars>" : '',
            !empty($p['no_gos']) ? "<no_gos>\n{$p['no_gos']}\n</no_gos>" : '',
            "<own_texts>\nHow {$f} writes (adopt tone, rhythm and stance; do not copy content):\n" . (self::samples() ?: '(none yet)') . "\n</own_texts>",
            "<interview>\n" . (self::interviewTranscript() ?: '(not started yet)') . "\n</interview>",
            "<knowledge_graph>\n{$f}'s relation to concepts (level, stances, experience, gaps). Be careful where there are gaps; adopt the stances:\n" . (Knowledge::forPrompt() ?: '(empty)') . "\n</knowledge_graph>",
        ]));
    }
}
