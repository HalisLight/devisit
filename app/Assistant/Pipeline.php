<?php
declare(strict_types=1);

namespace App\Assistant;

use App\Support\Sanitizer;

/**
 * Topics -> drafts -> revisions. Drafts are HTML (the CMS's rich-text block), sanitised
 * with the same allow-list as the admin editor. Nothing is ever published from here.
 */
final class Pipeline
{
    private const WRITING_RULES = "Write in the author's voice (first person where it fits, addressing the reader directly), clear and confident, no marketing filler, no buzzword chains.\n"
        . "State facts about laws, standards, programmes, deadlines and figures only when you are sure; otherwise phrase generally. No invented numbers, studies, quotes, rankings or client results.\n"
        . 'No client names or confidential details; nothing on behalf of partners. No emojis or decorative symbols.';

    private const HTML_RULES = 'contentHtml: the article body as HTML using only <h2>, <h3>, <p>, <ul>, <ol>, <li>, <strong>, <em>, <blockquote>, <a href>. No <h1> (the title is shown separately), no inline styles, no classes. 900-1400 words with <h2> sections, ending with a short "Häufige Fragen" section (<h2>, each question as <h3> with a short <p> answer). Internal links as <a href="/aktuelles/<slug>">.';

    public static function articleSchema(): array
    {
        $categories = array_column(Db::all("SELECT name FROM categories WHERE locale = 'de' ORDER BY id"), 'name');
        return Ai::obj([
            'title' => Ai::str(),
            'metaTitle' => Ai::str('max. 60 characters'),
            'metaDescription' => Ai::str('140-155 characters'),
            'excerpt' => Ai::str('1-2 sentences shown under the title and on the news list, max. 220 characters'),
            'keyword' => Ai::str('main search term'),
            'category' => Ai::str('one of: ' . implode(', ', $categories) . ' - or a new short category name if none fits'),
            'contentHtml' => Ai::str(),
            'linkedinPost' => Ai::str('LinkedIn post in the style of his own posts, pointing to the article, ends with a question to readers and 3-6 hashtags'),
        ]);
    }

    public static function suggestTopics(): array
    {
        $existing = array_column(Voice::existingArticles(), 'title');
        $recent = array_column(Db::all('SELECT title FROM ax_topics ORDER BY id DESC LIMIT 40'), 'title');
        $r = Ai::ask(Voice::context(), implode("\n\n", array_filter([
            'Suggest exactly 3 article topics (titles in German) for the DeVisIT news section that fit ' . Author::first() . '\'s topic pillars and are relevant now for his readers: ' . Author::current()['readers'] . '.',
            'No overlap with existing articles or recent suggestions.',
            "Keyword ownership (no cannibalisation): a new topic must not take a search term owned by an existing article as its main term. Open clusters without an article take priority.\n" . Seo::mapForPrompt(),
            "Existing articles:\n- " . implode("\n- ", $existing ?: ['(none)']),
            $recent ? "Recently suggested:\n- " . implode("\n- ", $recent) : '',
        ])), Ai::obj([
            'topics' => Ai::arr(Ai::obj([
                'title' => Ai::str(),
                'angle' => Ai::str(Author::first() . "'s thesis / angle in 1-2 sentences"),
                'keyword' => Ai::str('main search term in German, as people search it on Google'),
                'reason' => Ai::str('Why now: event, demand, gap'),
            ])),
        ]), 'high');
        $out = [];
        foreach (array_slice($r['topics'], 0, 3) as $t) {
            $id = Db::insert('ax_topics', $t + ['author' => Author::key(), 'status' => 'suggested', 'created_at' => Db::now()]);
            $out[] = Db::one('SELECT * FROM ax_topics WHERE id = :id', ['id' => $id]);
        }
        return $out;
    }

    public static function factCheck(string $html): string
    {
        $r = Ai::ask(
            'You are a strict fact-checking editor for ' . Author::current()['factcheck'] . ', and for business and market claims.',
            "Check this article for wrong or uncertain statements about laws, programmes, deadlines, standards, organisations, figures and market claims. List only real problems.\n\n" . strip_tags(str_replace(['</p>', '</h2>', '</h3>', '</li>'], "\n", $html)),
            Ai::obj(['issues' => Ai::arr(Ai::obj(['claim' => Ai::str(), 'problem' => Ai::str(), 'fix' => Ai::str()]))]),
            'high'
        );
        return implode("\n", array_map(static fn ($i) => "• {$i['claim']}\n  Problem: {$i['problem']}\n  Suggestion: {$i['fix']}", $r['issues']));
    }

    private static function saveDraft(array $a, array $extra): array
    {
        $html = Sanitizer::richText((string) $a['contentHtml']);
        $row = [
            'title' => $a['title'], 'meta_title' => $a['metaTitle'], 'meta_description' => $a['metaDescription'],
            'excerpt' => $a['excerpt'], 'keyword' => $a['keyword'], 'category' => $a['category'],
            'content_html' => $html, 'linkedin_post' => $a['linkedinPost'],
            'fact_check' => self::factCheck($html), 'preview_token' => Db::token(),
            'author' => Author::key(), 'status' => 'open', 'purpose' => 'article', 'version' => 1, 'created_at' => Db::now(),
        ];
        $id = Db::insert('ax_drafts', array_merge($row, $extra));
        return self::draft($id);
    }

    public static function draft(int $id): ?array
    {
        return Db::one('SELECT * FROM ax_drafts WHERE id = :id', ['id' => $id]);
    }

    private static function articleList(): string
    {
        return implode("\n", array_map(static fn ($a) => "- {$a['title']} -> /aktuelles/{$a['slug']}", Voice::existingArticles())) ?: '(none)';
    }

    public static function writeDraft(int $topicId): array
    {
        $t = Db::one('SELECT * FROM ax_topics WHERE id = :id', ['id' => $topicId]);
        if (!$t) {
            throw new \RuntimeException('Topic not found');
        }
        Db::update('ax_topics', ['status' => 'accepted'], 'id = :id', ['id' => $topicId]);
        $a = Ai::ask(Voice::context(), implode("\n\n", [
            self::WRITING_RULES,
            self::HTML_RULES,
            "Existing articles for internal links:\n" . self::articleList(),
            "Write an article.\nTopic: {$t['title']}\nAngle: {$t['angle']}\nMain search term: {$t['keyword']}",
        ]), self::articleSchema(), 'high', 24000);
        return self::saveDraft($a, ['topic_id' => $topicId]);
    }

    public static function reviseDraft(int $draftId, string $feedback): array
    {
        $d = self::draft($draftId);
        if (!$d) {
            throw new \RuntimeException('Draft not found');
        }
        $a = Ai::ask(Voice::context(), implode("\n\n", [
            self::WRITING_RULES,
            self::HTML_RULES,
            "Revise this draft following " . Author::first() . "'s instruction. Change only what the instruction concerns. The instruction may be in German or English; the article stays in German.\n\n<instruction>\n{$feedback}\n</instruction>",
            "<draft title=\"" . str_replace('"', "'", $d['title']) . "\">\n{$d['content_html']}\n</draft>",
            "<linkedin>\n" . ($d['linkedin_post'] ?? '') . "\n</linkedin>",
        ]), self::articleSchema(), 'high', 24000);
        Db::update('ax_drafts', ['status' => 'superseded'], 'id = :id', ['id' => $draftId]);
        return self::saveDraft($a, [
            'topic_id' => $d['topic_id'], 'post_id' => $d['post_id'], 'feed_item_id' => $d['feed_item_id'],
            'version' => (int) $d['version'] + 1, 'feedback' => $feedback,
        ]);
    }

    public static function openDrafts(): array
    {
        return Db::all("SELECT * FROM ax_drafts WHERE author = :a AND status = 'open' AND purpose = 'article' ORDER BY id DESC", ['a' => Author::key()]);
    }

    /** Rework an existing article for its keyword cluster. Publishing updates the post in place. */
    public static function enrichPost(string $clusterId): array
    {
        $c = Seo::find($clusterId);
        if (!$c || !$c['owner']) {
            throw new \RuntimeException('This cluster has no article.');
        }
        $post = Db::one("SELECT * FROM posts WHERE slug = :s AND locale = 'de'", ['s' => $c['owner']]);
        if (!$post) {
            throw new \RuntimeException("Article {$c['owner']} not found");
        }
        $body = Publisher::bodyHtml((int) $post['id']);
        $a = Ai::ask(Voice::context(), implode("\n\n", [
            self::WRITING_RULES,
            self::HTML_RULES,
            "Rework this existing article so that it fully answers the search intent \"{$c['intent']}\".",
            "Brief: {$c['brief']}",
            'Search Console queries (impressions, avg. position): ' . (implode('; ', array_map(static fn ($q) => "{$q['q']} ({$q['impressions']}, {$q['position']})", $c['queries'])) ?: '-'),
            "Other articles own these intents - only link there, do not take them over:\n" . Seo::mapForPrompt(),
            "Keep the existing statements and tone. Add sections with <h2>, remove repetition. No keyword stuffing.\n\nExisting articles for internal links:\n" . self::articleList(),
            "<article title=\"" . str_replace('"', "'", $post['title']) . "\">\n{$body}\n</article>",
        ]), self::articleSchema(), 'high', 24000);
        return self::saveDraft($a, ['post_id' => (int) $post['id'], 'feedback' => "SEO enrichment: {$c['id']}"]);
    }
}
