<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Blocks\BlockRenderer;
use App\Core\Request;
use App\Core\Response;
use App\Core\Url;
use App\Core\View;
use App\Models\Page;
use App\Models\SeoMeta;
use App\Models\Setting;
use App\Seo\SchemaBuilder;
use App\Seo\SeoResolver;
use App\Services\SiteContext;
use PDO;

final class PageController
{
    public function __construct(private PDO $pdo, private array $config)
    {
    }

    public function show(string $locale, string $slug): void
    {
        $pageModel = new Page($this->pdo);
        $page = $pageModel->findBySlug($slug, $locale);

        $isPreview = Request::query('preview') === '1';

        if (!$page) {
            Response::notFound($locale);
        }
        if ($page['status'] !== 'published' && !$isPreview) {
            Response::notFound($locale);
        }
        if ($isPreview) {
            (new \App\Auth\Auth($this->pdo))->requireLogin();
        }

        $siteSettings = (new Setting($this->pdo))->allForLocale($locale);
        $siteDefaults = [
            'site_name' => $siteSettings['company_info']['name'] ?? 'DeVisIT',
            'base_url' => $this->config['app_url'],
            'default_seo' => $siteSettings['default_seo'] ?? [],
        ];

        $canonicalPath = Url::page($page['slug'], $locale);
        $seoRow = (new SeoMeta($this->pdo))->find('page', (int) $page['id']);
        $seoRow = SeoResolver::resolveImageUrls($seoRow, $this->pdo, $siteDefaults['base_url']);
        $seo = SeoResolver::resolve($page, $seoRow, $siteDefaults, $canonicalPath);

        $translationUrl = null;

        $blockRenderer = new BlockRenderer($this->pdo, $this->config['root_path'] . '/templates/blocks');
        $bodyHtml = $blockRenderer->renderOwner('page', (int) $page['id']);

        $breadcrumbItems = [
            ['name' => 'Start', 'url' => $siteDefaults['base_url'] . Url::home($locale)],
        ];
        if ($page['slug'] !== 'home') {
            $breadcrumbItems[] = ['name' => $seo['breadcrumb_title'], 'url' => $seo['canonical']];
        }

        // A page with its own complete graph (the hand-written DeVisIT data: services, founder,
        // legal details) replaces the generated Organization/WebSite/WebPage nodes.
        $ownGraph = str_contains((string) ($seo['custom_jsonld'] ?? ''), '"@graph"');
        $schemaNodes = $ownGraph ? [] : [
            SchemaBuilder::organization($siteSettings['company_info'] ?? [], $siteDefaults['base_url']),
            SchemaBuilder::website($siteDefaults['site_name'], $siteDefaults['base_url'], $locale),
            SchemaBuilder::webPage($seo['title'], $seo['description'], $seo['canonical'], $siteDefaults['base_url'], $locale),
        ];
        // A hand-written graph may already carry its own breadcrumb: never output two.
        if ($page['slug'] !== 'home' && !str_contains((string) ($seo['custom_jsonld'] ?? ''), '"BreadcrumbList"')) {
            $schemaNodes[] = SchemaBuilder::breadcrumbList($breadcrumbItems);
        }
        $schemaHtml = ($seo['schema_enabled'] ?? true) ? SchemaBuilder::render($schemaNodes, $seo['custom_jsonld'] ?? null) : '';

        $context = SiteContext::build($this->pdo, $locale);

        $flash = $_SESSION['_flash'] ?? null;
        unset($_SESSION['_flash']);

        View::render('pages/default', [
            'locale' => $locale,
            'seo' => $seo,
            'schemaHtml' => $schemaHtml,
            'nav' => $context['nav'],
            'siteSettings' => $context['siteSettings'],
            'bodyClass' => $page['slug'] === 'home' ? 'home' : '',
            'currentUrl' => $canonicalPath,
            'translationUrl' => $translationUrl,
            'bodyHtml' => $bodyHtml,
            'isPreview' => $isPreview,
            'slug' => $page['slug'],
            'flash' => $flash,
        ]);
    }
}
