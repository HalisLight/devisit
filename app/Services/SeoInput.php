<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Sanitizer;

/** Turns the submitted $_POST['seo'] array into a clean payload for SeoMeta::save(). */
final class SeoInput
{
    /** @return array{data: array, error: ?string, redirectFrom: ?string} */
    public static function parse(array $raw): array
    {
        $customJsonLd = trim((string) ($raw['custom_jsonld'] ?? ''));
        if ($customJsonLd !== '' && Sanitizer::validateJson($customJsonLd) === null) {
            return ['data' => [], 'error' => 'Custom JSON-LD is not valid JSON — it was not saved.', 'redirectFrom' => null];
        }

        $data = [
            'meta_title' => self::nullIfEmpty($raw['meta_title'] ?? null),
            'meta_description' => self::nullIfEmpty($raw['meta_description'] ?? null),
            'canonical_url' => self::nullIfEmpty($raw['canonical_url'] ?? null),
            'robots_index' => isset($raw['robots_index']) ? 1 : 0,
            'robots_follow' => isset($raw['robots_follow']) ? 1 : 0,
            'og_title' => self::nullIfEmpty($raw['og_title'] ?? null),
            'og_description' => self::nullIfEmpty($raw['og_description'] ?? null),
            'og_image_id' => self::nullIfEmpty($raw['og_image_id'] ?? null) !== null ? (int) $raw['og_image_id'] : null,
            'twitter_title' => self::nullIfEmpty($raw['twitter_title'] ?? null),
            'twitter_description' => self::nullIfEmpty($raw['twitter_description'] ?? null),
            'twitter_image_id' => self::nullIfEmpty($raw['twitter_image_id'] ?? null) !== null ? (int) $raw['twitter_image_id'] : null,
            'focus_keyword' => self::nullIfEmpty($raw['focus_keyword'] ?? null),
            'breadcrumb_title' => self::nullIfEmpty($raw['breadcrumb_title'] ?? null),
            'schema_enabled' => isset($raw['schema_enabled']) ? 1 : 0,
            'schema_type' => self::nullIfEmpty($raw['schema_type'] ?? null),
            'custom_jsonld' => $customJsonLd !== '' ? $customJsonLd : null,
        ];

        return [
            'data' => $data,
            'error' => null,
            'redirectFrom' => self::nullIfEmpty($raw['redirect_from'] ?? null),
        ];
    }

    private static function nullIfEmpty(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);
        return $trimmed === '' ? null : $trimmed;
    }
}
