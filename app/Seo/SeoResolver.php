<?php
declare(strict_types=1);

namespace App\Seo;

use App\Core\Url;
use App\Models\Media;
use PDO;

/**
 * Resolves the final SEO tag values for a page/post: explicit seo_meta values win,
 * anything left empty falls back to a sensible generated default so every page
 * always has a title/description/canonical/OG/Twitter set — never blank tags.
 *
 * Input shapes:
 *   $owner        - the pages/posts row (needs: title, slug, excerpt?)
 *   $seo          - the seo_meta row for this owner, or null
 *   $siteDefaults - ['site_name' => ..., 'default_seo' => ['meta_description'=>.., 'og_image_url'=>..], 'base_url' => ...]
 *   $canonicalPath- the resolved absolute path for this page, e.g. "/aktuelles/foo" or "/leistungen.html"
 *   $featuredImageUrl - resolved URL of the post's featured image, if any
 */
final class SeoResolver
{
    /**
     * seo_meta stores og_image_id/twitter_image_id as media FKs, not URLs.
     * Resolve them here into the '_og_image_url'/'_twitter_image_url' keys
     * that resolve() reads, so an explicitly chosen SEO image actually renders.
     */
    public static function resolveImageUrls(?array $seoRow, PDO $pdo, string $baseUrl): ?array
    {
        if ($seoRow === null) {
            return null;
        }
        $mediaModel = new Media($pdo);

        if (!empty($seoRow['og_image_id'])) {
            $media = $mediaModel->find((int) $seoRow['og_image_id']);
            if ($media) {
                $seoRow['_og_image_url'] = Url::absolute($baseUrl, Url::upload($media['path']));
            }
        }
        if (!empty($seoRow['twitter_image_id'])) {
            $media = $mediaModel->find((int) $seoRow['twitter_image_id']);
            if ($media) {
                $seoRow['_twitter_image_url'] = Url::absolute($baseUrl, Url::upload($media['path']));
            }
        }

        return $seoRow;
    }

    public static function resolve(
        array $owner,
        ?array $seo,
        array $siteDefaults,
        string $canonicalPath,
        ?string $featuredImageUrl = null,
        string $ogType = 'website'
    ): array {
        $siteName = $siteDefaults['site_name'] ?? 'DeVisIT';
        $baseUrl = rtrim($siteDefaults['base_url'] ?? '', '/');
        $defaultDescription = $siteDefaults['default_seo']['meta_description'] ?? '';
        $defaultOgImage = $siteDefaults['default_seo']['og_image_url'] ?? null;

        $title = self::firstNonEmpty([$seo['meta_title'] ?? null]) ?? ($owner['title'] . ' | ' . $siteName);
        $description = self::firstNonEmpty([
            $seo['meta_description'] ?? null,
            $owner['excerpt'] ?? null,
            $defaultDescription,
        ]) ?? '';
        $canonical = self::firstNonEmpty([$seo['canonical_url'] ?? null]) ?? Url::canonical($baseUrl, $canonicalPath);

        $ogTitle = self::firstNonEmpty([$seo['og_title'] ?? null, $title]);
        $ogDescription = self::firstNonEmpty([$seo['og_description'] ?? null, $description]);
        $ogImage = $seo['_og_image_url'] ?? self::firstNonEmpty([$featuredImageUrl, $defaultOgImage]);

        $twitterTitle = self::firstNonEmpty([$seo['twitter_title'] ?? null, $ogTitle]);
        $twitterDescription = self::firstNonEmpty([$seo['twitter_description'] ?? null, $ogDescription]);
        $twitterImage = $seo['_twitter_image_url'] ?? $ogImage;

        // Facebook/X/LinkedIn only accept absolute image URLs; site defaults are stored relative.
        $ogImage = $ogImage ? Url::absolute($baseUrl, $ogImage) : null;
        $twitterImage = $twitterImage ? Url::absolute($baseUrl, $twitterImage) : null;

        $breadcrumbTitle = self::firstNonEmpty([$seo['breadcrumb_title'] ?? null, $owner['title'] ?? null]);

        $robotsIndex = $seo === null || (int) ($seo['robots_index'] ?? 1) === 1;
        $robotsFollow = $seo === null || (int) ($seo['robots_follow'] ?? 1) === 1;
        $robotsContent = ($robotsIndex ? 'index' : 'noindex') . ',' . ($robotsFollow ? 'follow' : 'nofollow');

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => $robotsContent,
            'og_type' => $ogType,
            'og_title' => $ogTitle,
            'og_description' => $ogDescription,
            'og_image' => $ogImage,
            'twitter_title' => $twitterTitle,
            'twitter_description' => $twitterDescription,
            'twitter_image' => $twitterImage,
            'breadcrumb_title' => $breadcrumbTitle,
            'focus_keyword' => $seo['focus_keyword'] ?? null,
            'schema_enabled' => $seo === null || (int) ($seo['schema_enabled'] ?? 1) === 1,
            'schema_type' => $seo['schema_type'] ?? null,
            'custom_jsonld' => $seo['custom_jsonld'] ?? null,
        ];
    }

    private static function firstNonEmpty(array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return $candidate;
            }
        }
        return null;
    }
}
