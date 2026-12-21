<?php
declare(strict_types=1);

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allow-list HTML sanitizer for the "Rich text" block only. Every other block
 * field (headings, button labels, alt text, etc.) is treated as plain text and
 * escaped on output — this sanitizer exists solely so editors can bold/italicize/
 * link/list inside a paragraph without being able to inject scripts, styles,
 * iframes or event handlers.
 */
final class Sanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u',
        'a', 'ul', 'ol', 'li', 'h2', 'h3', 'h4',
        'blockquote', 'code',
    ];

    private const ALLOWED_ATTRS = [
        'a' => ['href', 'title', 'target', 'rel'],
    ];

    private const ALLOWED_URL_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    public static function richText(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="utf-8"?><div id="__root__">' . $html . '</div>',
            LIBXML_NOERROR | LIBXML_NOWARNING
        );
        libxml_clear_errors();

        $root = $dom->getElementById('__root__');
        if (!$root) {
            return '';
        }

        self::cleanNode($dom, $root);

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $dom->saveHTML($child);
        }

        return trim($out);
    }

    private static function cleanNode(DOMDocument $dom, DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                    // Unwrap: keep the text/children, drop the disallowed tag itself.
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }

                self::stripDisallowedAttributes($child, $tag);
                self::cleanNode($dom, $child);
            } elseif (!($child instanceof \DOMText)) {
                // Drop comments, CDATA, processing instructions — keep plain text only.
                $node->removeChild($child);
            }
        }
    }

    private static function stripDisallowedAttributes(DOMElement $el, string $tag): void
    {
        $allowed = self::ALLOWED_ATTRS[$tag] ?? [];
        foreach (iterator_to_array($el->attributes ?? []) as $attr) {
            $name = strtolower($attr->name);
            if (!in_array($name, $allowed, true)) {
                $el->removeAttribute($attr->name);
                continue;
            }
            if ($name === 'href' && !self::isSafeUrl($attr->value)) {
                $el->removeAttribute('href');
            }
        }

        if ($tag === 'a' && $el->getAttribute('target') === '_blank') {
            $el->setAttribute('rel', 'noopener noreferrer nofollow');
        }
    }

    private static function isSafeUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || $url[0] === '/' || $url[0] === '#') {
            return true;
        }
        $scheme = parse_url($url, PHP_URL_SCHEME);
        if ($scheme === null) {
            // relative URL without scheme
            return true;
        }
        return in_array(strtolower($scheme), self::ALLOWED_URL_SCHEMES, true);
    }

    /** Validate a JSON string for the advanced "custom JSON-LD" field. Returns null if invalid. */
    public static function validateJson(string $json): ?array
    {
        $decoded = json_decode($json, true);
        return json_last_error() === JSON_ERROR_NONE && is_array($decoded) ? $decoded : null;
    }
}
