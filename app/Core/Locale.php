<?php
declare(strict_types=1);

namespace App\Core;

/**
 * The DeVisIT site is German only: every path belongs to "de", there is no
 * language prefix. Kept as a class so a second language can be added later
 * (prefix + supported list) without touching the callers.
 */
final class Locale
{
    public const DEFAULT = 'de';
    public const SUPPORTED = ['de'];

    /** Returns [locale, path]; with one language the path is unchanged. */
    public static function splitPath(string $path): array
    {
        return [self::DEFAULT, '/' . trim($path, '/')];
    }

    public static function isRtl(string $locale): bool
    {
        return false;
    }

    public static function prefix(string $locale): string
    {
        return '';
    }

    public static function url(string $locale, string $path): string
    {
        return '/' . ltrim($path, '/');
    }
}
