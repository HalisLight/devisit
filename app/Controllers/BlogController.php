<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Blocks\BlockRenderer;
use App\Core\Locale;
use App\Core\Request;
use App\Core\Response;
use App\Core\Url;
use App\Core\View;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\SeoMeta;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;
use App\Seo\SchemaBuilder;
use App\Seo\SeoResolver;
use App\Services\SiteContext;
use PDO;

final class BlogController
{
    private const PER_PAGE = 9;

    public function __construct(private PDO $pdo, private array $config)
    {
    }

    /** Card data for one post: category, image, date and author (linked when the author has a page). */
    public static function card(array $post, string $locale, Category $categories, Media $media): array
    {
        $cats = $categories->forPost((int) $post['id']);
        $image = $post['featured_image_id'] ? $media->find((int) $post['featured_image_id']) : null;
        $name = trim((string) ($post['author_name_override'] ?? '')) ?: 'DeVisIT';
        $profile = \App\Assistant\Author::byName($name);
        return [
            'title' => $post['title'],
            'excerpt' => $post['excerpt'],
            'url' => Url::post($post['slug'], $locale),
            'pill' => $cats[0]['name'] ?? null,
            'image' => $image ? Url::upload($image['path']) : null,
            'published_at' => $post['published_at'],
            'author' => $profile ? $profile['name'] : $name,
            'author_url' => $profile ? Url::author($profile['slug'], $locale) : null,
        ];
    }

    public function archive(string $locale): void
    {
        $postModel = new Post($this->pdo);
        $pageModel = new Page($this->pdo);
        $mediaModel = new Media($this->pdo);
        $categoryModel = new Category($this->pdo);

        $page = max(1, (int) (Request::query('page', '1')));
        $offset = ($page - 1) * self::PER_PAGE;

        // ?author=<slug>: only that author's articles (linked from the author page).
        $author = \App\Assistant\Author::bySlug((string) Request::query('author', ''));
        $authorNames = $author ? [$author['name']] : [];
        $total = $author ? $postModel->countPublishedByAuthor($locale, $authorNames) : $postModel->countPublished($locale);
        $posts = $author ? $postModel->publishedByAuthor($locale, $authorNames, self::PER_PAGE, $offset) : $postModel->published($locale, self::PER_PAGE, $offset);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        if ($page > $totalPages) {
            Response::notFound($locale);
        }

        $archivePage = $pageModel->findBySlug('aktuelles', $locale);
        $seoRow = $archivePage ? (new SeoMeta($this->pdo))->find('page', (int) $archivePage['id']) : null;
        $seoRow = \App\Seo\SeoResolver::resolveImageUrls($seoRow, $this->pdo, $this->config['app_url']);

        $siteSettings = (new Setting($this->pdo))->allForLocale($locale);
        $siteDefaults = [
            'site_name' => $siteSettings['company_info']['name'] ?? 'DeVisIT',
            'base_url' => $this->config['app_url'],
            'default_seo' => $siteSettings['default_seo'] ?? [],
        ];

        $canonicalPath = Url::archive($locale);
        $owner = [
            'title' => $archivePage['title'] ?? 'Aktuelles',
            'excerpt' => 'Einordnungen, Praxiswissen und Neuigkeiten rund um die digitale Transformation im Mittelstand – von DeVisIT aus Dortmund.',
        ];

        if ($author) {
            $owner['title'] = 'Beiträge von ' . $author['name'];
            $owner['excerpt'] = strip_tags($author['bio']);
            $seoRow = null;
        }
        // Every list page is its own canonical URL, so search engines crawl through to older articles.
        $pageQuery = static fn (int $p): string => ($q = http_build_query(array_filter(['author' => $author['slug'] ?? null, 'page' => $p > 1 ? $p : null]))) === '' ? '' : '?' . $q;
        $seo = SeoResolver::resolve($owner, $seoRow, $siteDefaults, $canonicalPath);
        if ($page > 1 && !$author) {
            $seo['canonical'] .= $pageQuery($page);
            $label = ' – Seite ' . $page;
            $cut = strrpos($seo['title'], ' | ');
            $seo['title'] = $cut === false ? $seo['title'] . $label : substr($seo['title'], 0, $cut) . $label . substr($seo['title'], $cut);
        }
        if ($author) {
            // The filtered list duplicates the archive and the author page: keep it out of the index.
            $seo['robots'] = 'noindex,follow';
        }

        $translationUrl = null;

        $cards = [];
        foreach ($posts as $post) {
            $cards[] = self::card($post, $locale, $categoryModel, $mediaModel);
        }

        $schemaNodes = [
            SchemaBuilder::organization($siteSettings['company_info'] ?? [], $siteDefaults['base_url']),
            SchemaBuilder::website($siteDefaults['site_name'], $siteDefaults['base_url'], $locale),
            SchemaBuilder::webPage($seo['title'], $seo['description'], $seo['canonical'], $siteDefaults['base_url'], $locale),
            SchemaBuilder::breadcrumbList([
                ['name' => 'Start', 'url' => $siteDefaults['base_url'] . Url::home($locale)],
                ['name' => $seo['breadcrumb_title'], 'url' => $seo['canonical']],
            ]),
        ];
        $schemaHtml = ($seo['schema_enabled'] ?? true) ? SchemaBuilder::render($schemaNodes, $seo['custom_jsonld'] ?? null) : '';

        $context = SiteContext::build($this->pdo, $locale);

        View::render('blog/archive', [
            'locale' => $locale,
            'seo' => $seo,
            'schemaHtml' => $schemaHtml,
            'nav' => $context['nav'],
            'siteSettings' => $context['siteSettings'],
            'bodyClass' => 'news-page',
            'currentUrl' => $canonicalPath,
            'translationUrl' => $translationUrl,
            'heroTitle' => $author ? $owner['title'] : ($archivePage['title'] ?? $owner['title']),
            'heroLead' => $owner['excerpt'],
            'filterAuthor' => $author,
            'cards' => $cards,
            'page' => $page,
            'prevUrl' => $page > 1 ? $canonicalPath . $pageQuery($page - 1) : null,
            'nextUrl' => $page < $totalPages ? $canonicalPath . $pageQuery($page + 1) : null,
            'pageUrl' => $pageQuery,
            'totalPages' => $totalPages,
        ]);
    }

    public function single(string $locale, string $slug): void
    {
        $postModel = new Post($this->pdo);
        $post = $postModel->findBySlug($slug, $locale);

        $isPreview = Request::query('preview') === '1';

        if (!$post) {
            Response::notFound($locale);
        }
        if ($post['status'] !== 'published' && !$isPreview) {
            Response::notFound($locale);
        }
        if ($isPreview) {
            (new \App\Auth\Auth($this->pdo))->requireLogin();
        }

        $categoryModel = new Category($this->pdo);
        $tagModel = new Tag($this->pdo);
        $mediaModel = new Media($this->pdo);
        $userModel = new User($this->pdo);

        $categories = $categoryModel->forPost((int) $post['id']);
        $tags = $tagModel->forPost((int) $post['id']);
        $featuredImage = $post['featured_image_id'] ? $mediaModel->find((int) $post['featured_image_id']) : null;
        $related = $postModel->getRelated((int) $post['id'], $locale);

        $authorName = $post['author_name_override'] ?: null;
        if (!$authorName && $post['author_id']) {
            $author = $userModel->find((int) $post['author_id']);
            $authorName = $author['name'] ?? null;
        }
        $authorName = $authorName ?? 'DeVisIT';
        $authorProfile = \App\Assistant\Author::byName($authorName);

        $siteSettings = (new Setting($this->pdo))->allForLocale($locale);
        $siteDefaults = [
            'site_name' => $siteSettings['company_info']['name'] ?? 'DeVisIT',
            'base_url' => $this->config['app_url'],
            'default_seo' => $siteSettings['default_seo'] ?? [],
        ];

        $canonicalPath = Url::post($post['slug'], $locale);
        $seoRow = (new SeoMeta($this->pdo))->find('post', (int) $post['id']);
        $seoRow = SeoResolver::resolveImageUrls($seoRow, $this->pdo, $siteDefaults['base_url']);
        $featuredImageUrl = $featuredImage ? Url::absolute($siteDefaults['base_url'], Url::upload($featuredImage['path'])) : null;
        $seo = SeoResolver::resolve($post, $seoRow, $siteDefaults, $canonicalPath, $featuredImageUrl, 'article');
        $seo['article_published_time'] = self::toIso($post['published_at'] ?? null);
        $seo['article_modified_time'] = self::toIso($post['updated_at'] ?? $post['published_at'] ?? null);

        $translationUrl = null;

        $blockRenderer = new BlockRenderer($this->pdo, $this->config['root_path'] . '/templates/blocks');
        $bodyHtml = $blockRenderer->renderOwner('post', (int) $post['id']);

        $schemaNodes = [
            SchemaBuilder::organization($siteSettings['company_info'] ?? [], $siteDefaults['base_url']),
            SchemaBuilder::website($siteDefaults['site_name'], $siteDefaults['base_url'], $locale),
            SchemaBuilder::webPage($seo['title'], $seo['description'], $seo['canonical'], $siteDefaults['base_url'], $locale),
            SchemaBuilder::breadcrumbList([
                ['name' => 'Start', 'url' => $siteDefaults['base_url'] . Url::home($locale)],
                ['name' => 'Aktuelles', 'url' => $siteDefaults['base_url'] . Url::archive($locale)],
                ['name' => $seo['breadcrumb_title'], 'url' => $seo['canonical']],
            ]),
            SchemaBuilder::blogPosting($post, $seo, $seo['canonical'], $siteDefaults['base_url'], $featuredImageUrl, $authorName),
        ];
        $schemaHtml = ($seo['schema_enabled'] ?? true) ? SchemaBuilder::render($schemaNodes, $seo['custom_jsonld'] ?? null) : '';

        $context = SiteContext::build($this->pdo, $locale);

        // "Weitere Beiträge": the hand-picked related posts first, then the newest other articles (3 in all).
        $shown = [(int) $post['id'] => true];
        $more = [];
        foreach (array_merge($related, $postModel->published($locale, 8, 0)) as $p) {
            if (count($more) < 3 && !isset($shown[(int) $p['id']])) {
                $shown[(int) $p['id']] = true;
                $more[] = $p;
            }
        }
        $relatedCards = array_map(fn ($p) => self::card($p, $locale, $categoryModel, $mediaModel), $more);

        View::render('blog/single', [
            'locale' => $locale,
            'seo' => $seo,
            'schemaHtml' => $schemaHtml,
            'nav' => $context['nav'],
            'siteSettings' => $context['siteSettings'],
            'bodyClass' => 'news-page news-single',
            'currentUrl' => $canonicalPath,
            'translationUrl' => $translationUrl,
            'post' => $post,
            'categories' => $categories,
            'tags' => $tags,
            'featuredImage' => $featuredImage,
            'authorName' => $authorName,
            'authorProfile' => $authorProfile,
            'bodyHtml' => $bodyHtml,
            'relatedCards' => $relatedCards,
            'isPreview' => $isPreview,
        ]);
    }

    /** Stored timestamps are UTC without a zone; og:article tags need ISO-8601. */
    private static function toIso(?string $datetime): ?string
    {
        if (!$datetime) {
            return null;
        }
        $ts = strtotime($datetime . ' UTC');
        return $ts ? gmdate('c', $ts) : null;
    }
}
