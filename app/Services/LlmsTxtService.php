<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Url;
use App\Models\Page;
use App\Models\Post;
use App\Models\SeoMeta;
use App\Models\Setting;
use PDO;

/**
 * Generates llms.txt / llms-full.txt following the llmstxt.org format: an H1 with
 * the site name, a blockquote summary, optional prose, then H2 "file list"
 * sections whose every item is a `[name](url)` link with optional `: notes`.
 * The `## Optional` section marks material a short-on-context reader may skip.
 *
 * Public, published content only. Never includes /admin URLs, drafts,
 * scheduled-but-unpublished content, or internal data the site does not already
 * publish itself.
 */
final class LlmsTxtService
{
    /** Reading order for the main pages; anything else is appended alphabetically. */
    private const PAGE_ORDER = ['home', 'leistungen', 'unternehmen', 'kontakt', 'impressum', 'datenschutz'];

    public static function generate(PDO $pdo, string $baseUrl, bool $full = false): string
    {
        $baseUrl = rtrim($baseUrl, '/');

        $settingModel = new Setting($pdo);
        $siteSettings = $settingModel->allForLocale('de');
        $siteName = $siteSettings['company_info']['name'] ?? 'DeVisIT';
        $description = $siteSettings['default_seo']['meta_description']
            ?? 'Strategy, Technology and Commercial Transformation for EMEA.';

        $pageModel = new Page($pdo);
        $postModel = new Post($pdo);
        $seoModel = new SeoMeta($pdo);
        $postModel->publishDuePosts();

        $lines = [];
        $lines[] = '# ' . self::inline($siteName);
        $lines[] = '';
        $lines[] = '> ' . self::inline($description);
        $lines[] = '';

        $intro = 'German-language site (de-DE).';
        if (!empty($siteSettings['company_info']['location'])) {
            $intro .= ' ' . self::inline($siteName) . ' is based in '
                . self::inline($siteSettings['company_info']['location']) . '.';
        }
        $lines[] = $intro;
        $lines[] = '';

        $lines[] = '## Main pages';
        foreach (self::orderedPages($pageModel) as $page) {
            $lines[] = self::item(
                // The home page is titled "DeVisIT", which reads as a duplicate of the H1 in a list.
                $page['slug'] === 'home' ? 'Home' : $page['title'],
                $baseUrl . Url::page($page['slug'], 'de'),
                self::pageNotes($seoModel, $page)
            );
        }
        $lines[] = '';

        $lines[] = '## News (Aktuelles)';
        $lines[] = self::item(
            'News archive',
            $baseUrl . Url::archive('de'),
            'All published articles and points of view.'
        );
        foreach ($postModel->published('de', $full ? 500 : 20, 0) as $post) {
            $lines[] = self::item(
                $post['title'],
                $baseUrl . Url::post($post['slug'], 'de'),
                $full ? ($post['excerpt'] ?? null) : null
            );
        }
        $lines[] = '';

        $contact = $siteSettings['contact_details'] ?? [];
        if (!empty($contact['email'])) {
            $lines[] = '## Contact';
            $notes = [];
            if (!empty($contact['phone'])) {
                $notes[] = 'Phone ' . self::inline($contact['phone']);
            }
            if (!empty($contact['location'])) {
                $notes[] = self::inline($contact['location']);
            }
            $lines[] = self::item(
                'Email ' . $contact['email'],
                'mailto:' . $contact['email'],
                $notes ? implode('. ', $notes) . '.' : null
            );
            $lines[] = self::item(
                'Contact page',
                $baseUrl . Url::page('kontakt', 'de'),
                'Contact details and directions.'
            );
            $lines[] = '';
        }

        $lines[] = '## Optional';
        $lines[] = self::item(
            'XML sitemap',
            $baseUrl . '/sitemap.xml',
            'Machine-readable index of every URL.'
        );
        if (!$full) {
            $lines[] = self::item(
                'llms-full.txt',
                $baseUrl . '/llms-full.txt',
                'Same index with a summary for every article.'
            );
        }
        $lines[] = '';

        return implode("\n", $lines);
    }

    /**
     * Published pages in reading order rather than alphabetically by title.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function orderedPages(Page $pageModel): array
    {
        $pages = array_filter(
            $pageModel->all('de'),
            // The news archive gets its own section below, so skip it here.
            static fn (array $p): bool => $p['status'] === 'published' && $p['slug'] !== 'aktuelles'
        );

        usort($pages, static function (array $a, array $b): int {
            $rankA = array_search($a['slug'], self::PAGE_ORDER, true);
            $rankB = array_search($b['slug'], self::PAGE_ORDER, true);
            $rankA = $rankA === false ? PHP_INT_MAX : $rankA;
            $rankB = $rankB === false ? PHP_INT_MAX : $rankB;

            return $rankA === $rankB ? strcmp((string) $a['title'], (string) $b['title']) : $rankA <=> $rankB;
        });

        return $pages;
    }

    /** Pages have no excerpt column, so the SEO meta description is the best summary available. */
    private static function pageNotes(SeoMeta $seoModel, array $page): ?string
    {
        $seo = $seoModel->find('page', (int) $page['id']);
        $notes = $seo['meta_description'] ?? null;

        return is_string($notes) && trim($notes) !== '' ? $notes : null;
    }

    /** One llmstxt.org list item: `- [name](url)` plus optional `: notes`. */
    private static function item(string $name, string $url, ?string $notes = null): string
    {
        $line = '- [' . self::inline($name) . '](' . $url . ')';
        if ($notes !== null && trim($notes) !== '') {
            $line .= ': ' . self::inline($notes);
        }
        return $line;
    }

    /** Collapses whitespace and escapes the brackets that would break a markdown link. */
    private static function inline(string $text): string
    {
        $text = preg_replace('/\s+/u', ' ', trim($text)) ?? $text;
        return str_replace(['[', ']'], ['\[', '\]'], $text);
    }
}
