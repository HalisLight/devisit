<?php
declare(strict_types=1);

namespace App\Assistant;

use App\Models\Category;
use App\Models\ContentBlock;
use App\Models\Post;
use App\Models\SeoMeta;
use App\Support\Sanitizer;
use App\Support\Slug;

/**
 * Turns an approved draft into a live news article (/aktuelles/<slug>). German only.
 * Only ever called from the author's explicit "Publish" tap.
 */
final class Publisher
{
    public static function postUrl(array $post): string
    {
        return Env::siteUrl() . \App\Core\Url::post(rawurlencode($post['slug']));
    }

    /** Current body of a post as HTML (all rich-text and quote blocks, in order). */
    public static function bodyHtml(int $postId): string
    {
        $html = '';
        foreach ((new ContentBlock(Env::pdo()))->forOwner('post', $postId, true) as $b) {
            if ($b['type'] === 'richtext') {
                $html .= ($b['data']['content'] ?? '') . "\n";
            } elseif ($b['type'] === 'quote' && !empty($b['data']['text'])) {
                $html .= '<blockquote><p>' . htmlspecialchars((string) $b['data']['text']) . "</p></blockquote>\n";
            }
        }
        return $html;
    }

    /** @return array{de: array, ar: null, arError: null, linkedinPost: ?string} (ar/arError kept for older Studio clients) */
    public static function publishDraft(int $draftId): array
    {
        $d = Pipeline::draft($draftId);
        if (!$d || $d['status'] !== 'open') {
            throw new \RuntimeException('This draft is no longer open.');
        }
        if ($d['purpose'] !== 'article') {
            throw new \RuntimeException('Briefings are not published.');
        }
        // Lock first, so a double tap cannot publish twice.
        Db::run("UPDATE ax_drafts SET status = 'publishing' WHERE id = :id AND status = 'open'", ['id' => $draftId]);
        if ((string) Db::value('SELECT status FROM ax_drafts WHERE id = :id', ['id' => $draftId]) !== 'publishing') {
            throw new \RuntimeException('This draft is already being published.');
        }
        try {
            $en = $d['post_id'] ? self::updatePost((int) $d['post_id'], $d) : self::createPost($d, 'de', bin2hex(random_bytes(8)));
        } catch (\Throwable $e) {
            Db::update('ax_drafts', ['status' => 'open'], 'id = :id', ['id' => $draftId]);
            throw $e;
        }
        Db::update('ax_drafts', ['status' => 'published', 'post_id' => (int) $en['id']], 'id = :id', ['id' => $draftId]);
        if ($d['topic_id']) {
            Db::update('ax_topics', ['status' => 'done'], 'id = :id', ['id' => (int) $d['topic_id']]);
        }
        // Approved text tells us how he wants to sound: learn from it (never blocks publishing).
        try {
            Knowledge::extract(strip_tags($d['content_html']), 'Article approved by ' . Author::first() . ": {$d['title']}", 'article', (int) $en['id']);
        } catch (\Throwable) {
        }

        return ['de' => $en, 'ar' => null, 'arError' => null, 'linkedinPost' => $d['linkedin_post']];
    }

    private static function createPost(array $d, string $locale, string $group): array
    {
        $posts = new Post(Env::pdo());
        $slug = Slug::unique(mb_substr(Slug::make($d['title'], $locale), 0, 120), static fn ($s) => $posts->slugExists($s, $locale));
        $id = $posts->create([
            'slug' => $slug, 'title' => $d['title'], 'excerpt' => $d['excerpt'],
            'author_name_override' => Author::current()['name'], 'status' => 'published',
            'published_at' => Db::now(), 'locale' => $locale, 'translation_group_id' => $group,
        ]);
        self::writeBody($id, $d['content_html']);
        self::writeSeo($id, $d);
        self::setCategory($id, (string) $d['category'], $locale);
        return $posts->find($id);
    }

    private static function updatePost(int $postId, array $d): array
    {
        $posts = new Post(Env::pdo());
        $p = $posts->find($postId);
        if (!$p) {
            throw new \RuntimeException('The article to update no longer exists.');
        }
        // Keep URL and original date; only content and SEO change.
        $posts->update($postId, ['title' => $d['title'], 'excerpt' => $d['excerpt'], 'updated_at' => Db::now()] + $p);
        self::writeBody($postId, $d['content_html']);
        self::writeSeo($postId, $d);
        return $posts->find($postId);
    }

    private static function writeBody(int $postId, string $html): void
    {
        $blocks = new ContentBlock(Env::pdo());
        $blocks->deleteAllForOwner('post', $postId);
        $blocks->add('post', $postId, 'richtext', ['content' => Sanitizer::richText($html)], 0);
    }

    private static function writeSeo(int $postId, array $d): void
    {
        (new SeoMeta(Env::pdo()))->save('post', $postId, [
            'meta_title' => mb_substr((string) $d['meta_title'], 0, 255),
            'meta_description' => mb_substr((string) $d['meta_description'], 0, 500),
            'focus_keyword' => $d['keyword'] ? mb_substr((string) $d['keyword'], 0, 160) : null,
        ]);
    }

    private static function setCategory(int $postId, string $name, string $locale, ?string $group = null): void
    {
        $name = trim($name);
        if ($name === '') {
            return;
        }
        $cats = new Category(Env::pdo());
        $row = Db::one('SELECT * FROM categories WHERE locale = :l AND LOWER(name) = LOWER(:n)', ['l' => $locale, 'n' => $name]);
        if (!$row && $group) {
            $row = Db::one('SELECT * FROM categories WHERE locale = :l AND translation_group_id = :g', ['l' => $locale, 'g' => $group]);
        }
        if (!$row) {
            $slug = Slug::unique(Slug::make($name, $locale), static fn ($s) => $cats->slugExists($s, $locale));
            $id = $cats->create($name, $slug, null, $locale, $group);
            $row = $cats->find($id);
        }
        (new Post(Env::pdo()))->setCategories($postId, [(int) $row['id']]);
    }

    /** The DeVisIT site is German only; there is no translation step. */
    public static function publishArabic(int $postId): array
    {
        throw new \RuntimeException('This site publishes in German only.');
    }
}
