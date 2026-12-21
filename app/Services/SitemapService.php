<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Url;
use App\Models\Page;
use App\Models\Post;
use PDO;

/** Builds sitemap.xml from the published pages and news articles. */
final class SitemapService
{
    public static function generate(PDO $pdo, string $baseUrl): string
    {
        $pageModel = new Page($pdo);
        $postModel = new Post($pdo);
        $postModel->publishDuePosts();

        $entries = [];

        // German only. Home first, then the other pages, then the articles.
        $pages = array_filter($pageModel->all('de'), static fn (array $p): bool => $p['status'] === 'published');
        usort($pages, static fn (array $a, array $b): int => ($b['slug'] === 'home') <=> ($a['slug'] === 'home'));
        foreach ($pages as $page) {
            $entries[] = self::entry($baseUrl, Url::page($page['slug'], 'de'), $page['updated_at'], []);
        }
        foreach ($postModel->published('de', 10000, 0) as $post) {
            $entries[] = self::entry($baseUrl, Url::post($post['slug'], 'de'), $post['updated_at'], []);
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach ($entries as $entry) {
            $xml .= $entry;
        }
        $xml .= '</urlset>';
        return $xml;
    }

    /** @param array<string, string> $alternates hreflang => path */
    private static function entry(string $baseUrl, string $path, ?string $updatedAt, array $alternates): string
    {
        $loc = self::xmlUrl($baseUrl, $path);
        $lastmod = $updatedAt ? gmdate('Y-m-d', strtotime($updatedAt . ' UTC')) : gmdate('Y-m-d');

        $xml = "  <url>\n    <loc>{$loc}</loc>\n    <lastmod>{$lastmod}</lastmod>\n";
        foreach ($alternates as $hreflang => $altPath) {
            $xml .= '    <xhtml:link rel="alternate" hreflang="' . $hreflang . '" href="' . self::xmlUrl($baseUrl, $altPath) . "\" />\n";
        }
        $xml .= "  </url>\n";
        return $xml;
    }

    private static function xmlUrl(string $baseUrl, string $path): string
    {
        return htmlspecialchars(Url::canonical($baseUrl, $path), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
