<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Services\LlmsTxtService;
use App\Services\RobotsService;
use App\Services\SitemapService;
use PDO;

final class SeoFilesController
{
    public function __construct(private PDO $pdo, private array $config)
    {
    }

    public function sitemap(): void
    {
        Response::text(SitemapService::generate($this->pdo, $this->config['app_url']), 'application/xml; charset=utf-8');
    }

    public function robots(): void
    {
        Response::text(RobotsService::generate($this->config['app_url']), 'text/plain; charset=utf-8');
    }

    public function llms(): void
    {
        Response::text(LlmsTxtService::generate($this->pdo, $this->config['app_url'], false), 'text/plain; charset=utf-8');
    }

    public function llmsFull(): void
    {
        Response::text(LlmsTxtService::generate($this->pdo, $this->config['app_url'], true), 'text/plain; charset=utf-8');
    }
}
