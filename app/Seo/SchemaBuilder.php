<?php
declare(strict_types=1);

namespace App\Seo;

use App\Core\Url;

/**
 * Builds valid JSON-LD structured data as a single @graph so a page never emits
 * more than one <script type="application/ld+json"> block (avoids duplicate/
 * conflicting schema). Each helper returns a node array to be merged into the graph.
 */
final class SchemaBuilder
{
    public static function organization(array $company, string $baseUrl): array
    {
        $node = [
            '@type' => 'Organization',
            '@id' => $baseUrl . '/#organization',
            'name' => $company['name'] ?? 'DeVisIT',
            'url' => $baseUrl . '/',
        ];
        if (!empty($company['logo_url'])) {
            // Google rejects a relative logo path — it must resolve on its own.
            $node['logo'] = [
                '@type' => 'ImageObject',
                'url' => Url::absolute($baseUrl, $company['logo_url']),
            ];
        }
        if (!empty($company['email'])) {
            $node['email'] = $company['email'];
        }
        if (!empty($company['phone'])) {
            $node['telephone'] = $company['phone'];
        }
        if (!empty($company['location'])) {
            $node['address'] = self::postalAddress((string) $company['location']);
        }
        if (!empty($company['social_links']) && is_array($company['social_links'])) {
            $sameAs = array_values(array_filter(array_map('trim', $company['social_links'])));
            if ($sameAs) {
                $node['sameAs'] = $sameAs;
            }
        }
        return $node;
    }

    public static function website(string $siteName, string $baseUrl, ?string $locale = null): array
    {
        $node = [
            '@type' => 'WebSite',
            '@id' => $baseUrl . '/#website',
            'name' => $siteName,
            'url' => $baseUrl . '/',
            'publisher' => ['@id' => $baseUrl . '/#organization'],
        ];
        if ($locale) {
            $node['inLanguage'] = $locale;
        }
        return $node;
    }

    public static function webPage(string $title, string $description, string $url, string $baseUrl, ?string $locale = null): array
    {
        $node = [
            '@type' => 'WebPage',
            '@id' => $url . '#webpage',
            'url' => $url,
            'name' => $title,
            'description' => $description,
            'isPartOf' => ['@id' => $baseUrl . '/#website'],
        ];
        if ($locale) {
            $node['inLanguage'] = $locale;
        }
        return $node;
    }

    /** "Dubai, United Arab Emirates" -> locality + country; a single value becomes the locality. */
    private static function postalAddress(string $location): array
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', $location))));
        $address = ['@type' => 'PostalAddress'];
        if ($parts) {
            $address['addressLocality'] = $parts[0];
        }
        if (count($parts) > 1) {
            $address['addressCountry'] = end($parts);
        }
        return $address;
    }

    /** @param array<int, array{name:string, url:string}> $items */
    public static function breadcrumbList(array $items): array
    {
        $listItems = [];
        foreach ($items as $index => $item) {
            $listItems[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ];
        }
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => $listItems,
        ];
    }

    public static function blogPosting(array $post, array $seo, string $url, string $baseUrl, ?string $imageUrl, ?string $authorName): array
    {
        $node = [
            '@type' => 'BlogPosting',
            '@id' => $url . '#article',
            'mainEntityOfPage' => ['@id' => $url . '#webpage'],
            'headline' => $post['title'],
            'description' => $seo['description'] ?? ($post['excerpt'] ?? ''),
            'datePublished' => self::toIso($post['published_at'] ?? null),
            'dateModified' => self::toIso($post['updated_at'] ?? $post['published_at'] ?? null),
            'publisher' => ['@id' => $baseUrl . '/#organization'],
            'author' => [
                '@type' => 'Person',
                'name' => $authorName ?? 'DeVisIT',
            ],
        ];
        if (!empty($post['locale'])) {
            $node['inLanguage'] = $post['locale'];
        }
        if ($imageUrl) {
            $node['image'] = ['@type' => 'ImageObject', 'url' => $imageUrl];
        }
        return $node;
    }

    public static function faqPage(array $qaPairs): array
    {
        $entities = [];
        foreach ($qaPairs as $pair) {
            if (empty($pair['question']) || empty($pair['answer'])) {
                continue;
            }
            $entities[] = [
                '@type' => 'Question',
                'name' => $pair['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $pair['answer'],
                ],
            ];
        }
        return ['@type' => 'FAQPage', 'mainEntity' => $entities];
    }

    /**
     * Assembles the final @graph, appends a validated custom JSON-LD node if provided,
     * and renders the single <script> tag. Returns '' if schema is disabled for this owner.
     */
    public static function render(array $nodes, ?string $customJsonLd = null): string
    {
        if ($customJsonLd) {
            $decoded = json_decode($customJsonLd, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                // A complete graph ({"@context", "@graph": [...]}) contributes its nodes.
                if (isset($decoded['@graph']) && is_array($decoded['@graph'])) {
                    $nodes = array_merge($nodes, $decoded['@graph']);
                } else {
                    unset($decoded['@context']);
                    $nodes[] = $decoded;
                }
            }
        }

        $graph = [
            '@context' => 'https://schema.org',
            '@graph' => $nodes,
        ];

        $json = json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        return '<script type="application/ld+json">' . $json . '</script>';
    }

    private static function toIso(?string $datetime): ?string
    {
        if (!$datetime) {
            return null;
        }
        $ts = strtotime($datetime . ' UTC');
        return $ts ? gmdate('c', $ts) : null;
    }
}
