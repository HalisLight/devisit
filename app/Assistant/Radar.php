<?php
declare(strict_types=1);

namespace App\Assistant;

/**
 * Weekly radar: fetch news from RSS feeds and Hacker News, let the AI score them for
 * the author's field, then ask him one question about the most relevant item.
 */
final class Radar
{
    public const QUESTIONS_PER_WEEK = 1;
    private const MAX_AGE_DAYS = 14;
    private const UA = 'Mozilla/5.0 (compatible; devisit.de-radar/1.0)';

    /** Sources come from the author definition (Author: 'sources'); seeded per author. */
    public static function seedSources(): void
    {
        foreach (Author::current()['sources'] as [$name, $url, $kind, $cat]) {
            $hash = sha1(Author::key() . '|' . $url);
            if (!Db::value('SELECT id FROM ax_sources WHERE url_hash = :h', ['h' => $hash])) {
                Db::insert('ax_sources', ['author' => Author::key(), 'name' => $name, 'url' => $url, 'url_hash' => $hash, 'kind' => $kind, 'category' => $cat, 'active' => 1]);
            }
        }
    }

    private static function get(string $url): string
    {
        for ($i = 1; ; $i++) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 30, CURLOPT_USERAGENT => self::UA, CURLOPT_ENCODING => '']);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if (is_string($body) && $code < 400) {
                return $body;
            }
            if ($i >= 2) {
                throw new \RuntimeException($body === false ? 'no answer' : "HTTP {$code}");
            }
        }
    }

    private static function strip(?string $html): string
    {
        $t = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return mb_substr(trim((string) preg_replace('/\s+/u', ' ', $t)), 0, 800);
    }

    private static function fetchRss(array $s): array
    {
        $xml = self::get($s['url']);
        // Some feeds contain bare "&" which strict XML parsers reject.
        $xml = preg_replace('/&(?!(?:[a-zA-Z]+|#\d+|#x[0-9a-fA-F]+);)/', '&amp;', $xml);
        libxml_use_internal_errors(true);
        $doc = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA);
        if (!$doc) {
            throw new \RuntimeException('feed not readable');
        }
        $items = [];
        $entries = isset($doc->channel->item) ? $doc->channel->item : ($doc->item ?? $doc->entry ?? []);
        foreach ($entries as $e) {
            $link = (string) ($e->link['href'] ?? '') ?: (string) $e->link;
            $date = (string) ($e->pubDate ?? '') ?: (string) ($e->updated ?? '') ?: (string) ($e->published ?? '');
            $content = $e->children('content', true);
            $items[] = [
                'guid' => $s['id'] . ':' . ((string) ($e->guid ?? '') ?: ((string) ($e->id ?? '') ?: ($link ?: (string) $e->title))),
                'title' => trim((string) $e->title),
                'url' => $link ?: null,
                'summary' => self::strip((string) ($e->description ?? '') ?: ((string) ($e->summary ?? '') ?: (string) ($content->encoded ?? ''))),
                'published_at' => $date && strtotime($date) ? gmdate('Y-m-d H:i:s', strtotime($date)) : null,
            ];
        }
        return $items;
    }

    /** Hacker News via the Algolia API; `url` holds the query. Only stories with some traction. */
    private static function fetchHn(array $s): array
    {
        $since = time() - self::MAX_AGE_DAYS * 86400;
        $hits = [];
        foreach (preg_split('/\s+OR\s+/', $s['url']) as $term) {
            $u = 'https://hn.algolia.com/api/v1/search_by_date?tags=story&query=' . rawurlencode($term)
                . "&numericFilters=points>15,created_at_i>{$since}&hitsPerPage=20&restrictSearchableAttributes=title&typoTolerance=false";
            foreach ((json_decode(self::get($u), true)['hits'] ?? []) as $h) {
                $hits[$h['objectID']] = $h;
            }
        }
        return array_map(static fn ($h) => [
            'guid' => 'hn:' . $h['objectID'],
            'title' => $h['title'],
            'url' => $h['url'] ?? "https://news.ycombinator.com/item?id={$h['objectID']}",
            'summary' => "{$h['points']} points, {$h['num_comments']} comments on Hacker News: https://news.ycombinator.com/item?id={$h['objectID']}",
            'published_at' => gmdate('Y-m-d H:i:s', strtotime($h['created_at'])),
        ], array_values($hits));
    }

    /** Pull all active sources; store unseen recent items. */
    public static function fetchAll(): array
    {
        $added = 0;
        $errors = [];
        $cutoff = gmdate('Y-m-d H:i:s', time() - self::MAX_AGE_DAYS * 86400);
        foreach (Db::all('SELECT * FROM ax_sources WHERE author = :a AND active = 1', ['a' => Author::key()]) as $s) {
            try {
                $items = $s['kind'] === 'hn' ? self::fetchHn($s) : self::fetchRss($s);
                foreach ($items as $it) {
                    if ($it['title'] === '' || ($it['published_at'] && $it['published_at'] < $cutoff)) {
                        continue;
                    }
                    $hash = sha1($it['guid']);
                    if (Db::value('SELECT id FROM ax_feed_items WHERE guid_hash = :h', ['h' => $hash])) {
                        continue;
                    }
                    Db::insert('ax_feed_items', [
                        'source_id' => (int) $s['id'], 'guid_hash' => $hash, 'title' => mb_substr($it['title'], 0, 500),
                        'url' => $it['url'] ? mb_substr($it['url'], 0, 1000) : null, 'summary' => $it['summary'],
                        'published_at' => $it['published_at'], 'status' => 'new', 'created_at' => Db::now(),
                    ]);
                    $added++;
                }
                Db::update('ax_sources', ['last_fetched_at' => Db::now(), 'last_error' => null], 'id = :id', ['id' => (int) $s['id']]);
            } catch (\Throwable $e) {
                $errors[] = "{$s['name']}: {$e->getMessage()}";
                Db::update('ax_sources', ['last_fetched_at' => Db::now(), 'last_error' => mb_substr($e->getMessage(), 0, 500)], 'id = :id', ['id' => (int) $s['id']]);
            }
        }
        return ['added' => $added, 'errors' => $errors];
    }

    /** Score new items in batches of 40. Returns how many were looked at. */
    public static function triage(): int
    {
        $items = Db::all("SELECT i.id, i.title, i.summary, s.name AS source, s.category FROM ax_feed_items i JOIN ax_sources s ON s.id = i.source_id WHERE s.author = :a AND i.status = 'new' ORDER BY i.id DESC LIMIT 40", ['a' => Author::key()]);
        if (!$items) {
            return 0;
        }
        $r = Ai::ask(Voice::context(), implode("\n\n", [
            'Score these news items for ' . Author::first() . "'s radar. He wants to see new topics early - especially what appears in community sources (category forum) before the trade press picks it up.",
            'Highly relevant: ' . Author::current()['radar'] . '. Routine product news and single vendor advisories score low unless they show a pattern.',
            implode("\n", array_map(static fn ($i) => "<item id=\"{$i['id']}\" source=\"{$i['source']}\" category=\"{$i['category']}\">\n{$i['title']}\n{$i['summary']}\n</item>", $items)),
        ]), Ai::obj([
            'items' => Ai::arr(Ai::obj([
                'id' => Ai::int(),
                'relevance' => Ai::int('0 irrelevant, 1 side topic, 2 relevant, 3 early signal right in his field'),
                'why' => Ai::str('One sentence: why relevant for ' . Author::first() . ' and his readers'),
                'nodes' => Ai::arr(Ai::str(), 'Concepts affected, canonical names'),
            ])),
        ]), 'low', 12000);
        foreach ($r['items'] as $t) {
            $rel = max(0, min(3, (int) $t['relevance']));
            Db::update('ax_feed_items', ['relevance' => $rel, 'why' => $t['why'], 'nodes' => json_encode($t['nodes'], JSON_UNESCAPED_UNICODE), 'status' => $rel >= 2 ? 'triaged' : 'ignored'], "id = :id AND status = 'new'", ['id' => (int) $t['id']]);
        }
        // Anything the model skipped leaves the queue instead of being re-scored forever.
        foreach ($items as $i) {
            Db::run("UPDATE ax_feed_items SET status = 'ignored' WHERE id = :id AND status = 'new'", ['id' => (int) $i['id']]);
        }
        return count($items);
    }

    public static function quotaLeft(): int
    {
        $asked = (int) Db::value("SELECT COUNT(*) FROM ax_interview WHERE author = :a AND kind = 'radar' AND asked_at >= :since", ['a' => Author::key(), 'since' => gmdate('Y-m-d H:i:s', time() - 7 * 86400)]);
        return max(0, self::QUESTIONS_PER_WEEK - $asked);
    }

    /**
     * Pick the most relevant un-asked item and phrase a question. Unknown concept: make him aware;
     * known: check depth; expert: ask for his stance (article material).
     */
    public static function nextQuestion(bool $force = false, string $channel = 'telegram'): ?array
    {
        if (!$force && self::quotaLeft() <= 0) {
            return null;
        }
        $item = Db::one("SELECT i.*, s.name AS source FROM ax_feed_items i JOIN ax_sources s ON s.id = i.source_id WHERE s.author = :a AND i.status = 'triaged' ORDER BY i.relevance DESC, i.published_at DESC LIMIT 1", ['a' => Author::key()]);
        if (!$item) {
            return null;
        }
        $q = Ai::ask(Voice::context(), implode("\n\n", [
            "Occasion ({$item['source']}): {$item['title']}\n{$item['summary']}\nWhy relevant: {$item['why']}",
            'What is known about ' . Author::first() . '\'s knowledge (levels: ' . implode(' / ', Knowledge::LEVELS) . "):\n" . (Knowledge::forPrompt() ?: '(empty)'),
            'Write one question to ' . Author::first() . ' in German. If the concept is new to him: raise awareness (briefly why it could matter to him) and ask whether he knows it. If he knows it: check his depth with a concrete question. If he is an expert: ask for his view, the kind that could become an article.',
            'Collegial, not lecturing, no exam atmosphere, at most 3 sentences, start with the occasion.',
        ]), Ai::obj([
            'intent' => Ai::enum(['raise_awareness', 'check_knowledge', 'ask_stance']),
            'question' => Ai::str(),
        ]), 'medium', 4000);
        Db::update('ax_feed_items', ['status' => 'asked'], 'id = :id', ['id' => (int) $item['id']]);
        $id = Db::insert('ax_interview', ['author' => Author::key(), 'question' => $q['question'], 'topic' => $q['intent'], 'kind' => 'radar', 'feed_item_id' => (int) $item['id'], 'channel' => $channel, 'asked_at' => Db::now()]);
        return ['id' => $id, 'question' => $q['question'], 'item' => $item];
    }

    /** A private briefing for the author to read - never published. */
    public static function briefing(int $itemId): array
    {
        $it = Db::one('SELECT * FROM ax_feed_items WHERE id = :id', ['id' => $itemId]);
        if (!$it) {
            throw new \RuntimeException('News item not found');
        }
        $e = Ai::ask(
            'You are a senior analyst for ' . Author::current()['radar'] . ', writing an internal briefing for ' . Author::current()['name'] . '. Factual, precise, no invented facts; mark uncertainty as such.',
            "Write a briefing on this news item:\n{$it['title']}\n{$it['summary']}\nSource: {$it['url']}",
            Ai::obj([
                'title' => Ai::str(),
                'contentHtml' => Ai::str('HTML (<h2>, <p>, <ul>, <li>, <strong>, <a href>), 400-700 words: what happened, why it matters for his readers and markets, context (regulation, standards, market), what decision makers should ask now, 3 sources to read further'),
            ]),
            'high'
        );
        $id = Db::insert('ax_drafts', [
            'author' => Author::key(), 'title' => $e['title'], 'content_html' => \App\Support\Sanitizer::richText($e['contentHtml']), 'purpose' => 'explainer',
            'feed_item_id' => $itemId, 'status' => 'open', 'version' => 1, 'preview_token' => Db::token(), 'created_at' => Db::now(),
        ]);
        return Pipeline::draft($id);
    }

    /**
     * A URL shared by the author (/source). A feed, or a site that announces one, becomes a radar
     * source; a single article is read, stored in the knowledge graph and queued for the radar.
     * @return array{type: string, name: string}
     */
    public static function addFromUrl(string $url): array
    {
        if (!preg_match('#^https?://#i', $url)) {
            throw new \RuntimeException('Please send a full link starting with https://');
        }
        $body = self::get($url);
        $isFeed = preg_match('/^\s*(<\?xml[^>]*>\s*)?(<!--.*?-->\s*)*<(rss|feed|rdf:RDF)\b/is', $body);
        $feedUrl = $isFeed ? $url : null;
        if (!$feedUrl && preg_match_all('/<link[^>]+>/i', $body, $links)) {
            foreach ($links[0] as $l) {
                if (preg_match('/type=["\']application\/(rss|atom)\+xml["\']/i', $l) && preg_match('/href=["\']([^"\']+)["\']/i', $l, $h)) {
                    $feedUrl = self::absolute(html_entity_decode($h[1]), $url);
                    break;
                }
            }
        }
        $title = preg_match('/<title[^>]*>(.*?)<\/title>/is', $body, $t) ? self::strip($t[1]) : (parse_url($url, PHP_URL_HOST) ?: $url);
        $host = preg_replace('/^www\./', '', (string) parse_url($url, PHP_URL_HOST));
        $isHome = in_array(rtrim((string) parse_url($url, PHP_URL_PATH), '/'), ['', '/blog', '/news', '/feed'], true);

        // A feed, or a homepage that announces one: becomes a weekly radar source.
        if ($feedUrl && ($isFeed || $isHome)) {
            $hash = sha1(Author::key() . '|' . $feedUrl);
            $name = mb_substr($isFeed ? $host : ($title ?: $host), 0, 120);
            if (!Db::value('SELECT id FROM ax_sources WHERE url_hash = :h', ['h' => $hash])) {
                Db::insert('ax_sources', ['author' => Author::key(), 'name' => $name, 'url' => $feedUrl, 'url_hash' => $hash, 'kind' => 'rss', 'category' => 'shared', 'active' => 1]);
            }
            return ['type' => 'source', 'name' => $name];
        }

        // A single article: read it, learn from it, queue it for the radar.
        $text = self::articleText($body);
        if (mb_strlen($text) < 200) {
            throw new \RuntimeException('I could not read text on that page (maybe it needs a login).');
        }
        $src = Db::one("SELECT id FROM ax_sources WHERE author = :a AND kind = 'shared'", ['a' => Author::key()]);
        $srcId = $src ? (int) $src['id'] : Db::insert('ax_sources', ['author' => Author::key(), 'name' => 'Shared by ' . Author::first(), 'url' => 'shared:' . Author::key(), 'url_hash' => sha1('shared|' . Author::key()), 'kind' => 'shared', 'category' => 'shared', 'active' => 0]);
        $hash = sha1($srcId . ':' . $url);
        if (!Db::value('SELECT id FROM ax_feed_items WHERE guid_hash = :h', ['h' => $hash])) {
            Db::insert('ax_feed_items', [
                'source_id' => $srcId, 'guid_hash' => $hash, 'title' => mb_substr($title, 0, 500), 'url' => mb_substr($url, 0, 1000),
                'summary' => mb_substr($text, 0, 800), 'published_at' => Db::now(), 'relevance' => 3,
                'why' => 'Shared by ' . Author::first() . ' as interesting', 'status' => 'triaged', 'created_at' => Db::now(),
            ]);
        }
        Knowledge::extract(mb_substr($text, 0, 12000), Author::first() . " shared this article as interesting: {$title} ({$url}). Record the concepts; his stance only if he stated one.", 'shared');
        return ['type' => 'article', 'name' => $title];
    }

    private static function absolute(string $href, string $base): string
    {
        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }
        $p = parse_url($base);
        $root = $p['scheme'] . '://' . $p['host'];
        return str_starts_with($href, '//') ? $p['scheme'] . ':' . $href : $root . '/' . ltrim($href, '/');
    }

    /** Main text of an HTML page: paragraphs inside <article> or <main> if present. */
    private static function articleText(string $html): string
    {
        $html = preg_replace('#<(script|style|nav|header|footer|aside|form)\b.*?</\1>#is', ' ', $html);
        if (preg_match('#<article\b.*?</article>#is', $html, $m) || preg_match('#<main\b.*?</main>#is', $html, $m)) {
            $html = $m[0];
        }
        preg_match_all('#<(p|h2|h3|li)\b[^>]*>(.*?)</\1>#is', $html, $m);
        $parts = array_filter(array_map(static fn ($x) => trim(html_entity_decode(strip_tags($x), ENT_QUOTES | ENT_HTML5, 'UTF-8')), $m[2]), static fn ($x) => mb_strlen($x) > 30);
        return trim((string) preg_replace('/[ \t]+/u', ' ', implode("\n", $parts)));
    }

    public static function sources(): array
    {
        return Db::all("SELECT id, name, url, kind, category, last_error FROM ax_sources WHERE author = :a AND kind <> 'shared' AND active = 1 ORDER BY id", ['a' => Author::key()]);
    }

    /** Articles the author shared with /source (they are in the knowledge graph). */
    public static function sharedArticles(int $limit = 5): array
    {
        return Db::all("SELECT i.id, i.title, i.url, i.status FROM ax_feed_items i JOIN ax_sources s ON s.id = i.source_id WHERE s.author = :a AND s.kind = 'shared' AND i.status <> 'removed' ORDER BY i.id DESC LIMIT {$limit}", ['a' => Author::key()]);
    }

    public static function removeSource(int $id): ?string
    {
        $s = Db::one('SELECT name FROM ax_sources WHERE id = :id AND author = :a', ['id' => $id, 'a' => Author::key()]);
        if ($s) {
            Db::run('UPDATE ax_sources SET active = 0 WHERE id = :id', ['id' => $id]);
            Db::run("UPDATE ax_feed_items SET status = 'removed' WHERE source_id = :id AND status IN ('new', 'triaged')", ['id' => $id]);
        }
        return $s['name'] ?? null;
    }

    /** Take a shared article out of the radar queue (its graph entries stay). */
    public static function removeArticle(int $id): ?string
    {
        $i = Db::one('SELECT i.title FROM ax_feed_items i JOIN ax_sources s ON s.id = i.source_id WHERE i.id = :id AND s.author = :a', ['id' => $id, 'a' => Author::key()]);
        if ($i) {
            Db::run("UPDATE ax_feed_items SET status = 'removed' WHERE id = :id", ['id' => $id]);
        }
        return $i['title'] ?? null;
    }
}
