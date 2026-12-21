<?php
declare(strict_types=1);

namespace App\Core;

/** Generates locale-aware, clean (no .php) internal URLs. */
final class Url
{
    /** News archive and articles live under this path (German: "Aktuelles"). */
    public const NEWS = '/aktuelles';

    public static function home(string $locale = 'de'): string
    {
        return '/';
    }

    /**
     * Pages keep the addresses of the former static site (/leistungen.html), so
     * existing links and search rankings stay valid.
     */
    public static function page(string $slug, string $locale = 'de'): string
    {
        if ($slug === 'home') {
            return self::home($locale);
        }
        // The archive page row only holds title/SEO; its address is the news list.
        if ($slug === 'aktuelles') {
            return self::archive($locale);
        }
        return '/' . ltrim($slug, '/') . '.html';
    }

    public static function post(string $slug, string $locale = 'de'): string
    {
        return self::NEWS . '/' . ltrim($slug, '/');
    }

    public static function author(string $slug, string $locale = 'de'): string
    {
        return '/autoren/' . rawurlencode($slug);
    }

    public static function archive(string $locale = 'de'): string
    {
        return self::NEWS;
    }

    public static function asset(string $path): string
    {
        $relative = ltrim($path, '/');
        $file = __DIR__ . '/../../public/assets/' . $relative;
        $version = is_file($file) ? filemtime($file) : false;

        return '/assets/' . $relative . ($version !== false ? '?v=' . $version : '');
    }

    public static function upload(string $path): string
    {
        return '/uploads/' . ltrim($path, '/');
    }

    public static function absolute(string $baseUrl, string $path): string
    {
        if (preg_match('#^https?://#i', $path) === 1) {
            return $path;
        }
        return rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
    }

    /**
     * Percent-encodes each path segment per RFC 3986, leaving the slashes intact.
     * Needed for the Arabic slugs: sitemap.xml requires escaped URLs, and a raw
     * UTF-8 <loc> is rejected by strict validators. Decodes first so calling this
     * twice can never double-encode.
     */
    /**
     * Absolute, RFC 3986-encoded URL for an internal path — the form canonical,
     * hreflang, og:url, JSON-LD @id and sitemap <loc> must all agree on.
     */
    public static function canonical(string $baseUrl, string $path): string
    {
        return rtrim($baseUrl, '/') . self::encodePath('/' . ltrim($path, '/'));
    }

    public static function encodePath(string $path): string
    {
        $segments = explode('/', $path);
        foreach ($segments as $i => $segment) {
            if ($segment === '') {
                continue;
            }
            $segments[$i] = rawurlencode(rawurldecode($segment));
        }
        return implode('/', $segments);
    }
}
