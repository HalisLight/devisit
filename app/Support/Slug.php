<?php
declare(strict_types=1);

namespace App\Support;

/**
 * URL slugs for German titles: lower case, umlauts and ß spelled out
 * ("Über Größe" -> "ueber-groesse"), every other non-letter becomes a hyphen.
 */
final class Slug
{
    private const DE = ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'Ä' => 'ae', 'Ö' => 'oe', 'Ü' => 'ue', 'ẞ' => 'ss'];

    public static function make(string $text, string $locale = 'de'): string
    {
        $text = strtr(trim($text), self::DE);
        $text = mb_strtolower($text, 'UTF-8');
        // Strip remaining accents (é -> e) where the intl/iconv transliteration is available.
        if (function_exists('transliterator_transliterate')) {
            $text = (string) transliterator_transliterate('Any-Latin; Latin-ASCII', $text);
        } elseif (function_exists('iconv')) {
            $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            // Some iconv builds spell accents out as separate marks ("e'" / "'e"): drop them.
            $text = $t !== false ? str_replace(["'", '`', '^', '"', '~'], '', $t) : $text;
        }

        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? $text;
        $text = trim($text, '-');
        $text = preg_replace('/-{2,}/', '-', $text) ?? $text;

        return $text === '' ? 'item' : $text;
    }

    /** Appends -2, -3, ... until $isTaken($candidate) returns false. */
    public static function unique(string $base, callable $isTaken): string
    {
        $slug = $base;
        $suffix = 2;
        while ($isTaken($slug)) {
            $slug = $base . '-' . $suffix;
            $suffix++;
        }
        return $slug;
    }
}
