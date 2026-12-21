<?php
declare(strict_types=1);

namespace App\Services;

final class RobotsService
{
    public static function generate(string $baseUrl): string
    {
        $baseUrl = rtrim($baseUrl, '/');

        return implode("\n", [
            'User-agent: *',
            'Disallow: /admin/',
            'Disallow: /*?preview=1',
            'Allow: /',
            '',
            'Sitemap: ' . $baseUrl . '/sitemap.xml',
            '',
            '# LLM-readable site index (https://llmstxt.org/)',
            '# ' . $baseUrl . '/llms.txt',
            '# ' . $baseUrl . '/llms-full.txt',
            '',
        ]);
    }
}
