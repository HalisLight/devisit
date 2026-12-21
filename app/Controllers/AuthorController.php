<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Assistant\Author;
use App\Core\Response;
use App\Core\Url;
use App\Core\View;
use App\Models\Category;
use App\Models\Post;
use App\Models\Setting;
use App\Seo\SchemaBuilder;
use App\Seo\SeoResolver;
use App\Services\SiteContext;
use PDO;

/** /autoren/<slug>: short profile, the latest 5 articles, link to all of them (/aktuelles?author=<slug>). */
final class AuthorController
{
    public function __construct(private PDO $pdo, private array $config)
    {
    }

    public function show(string $locale, string $slug): void
    {
        $author = Author::bySlug($slug);
        if (!$author) {
            Response::notFound($locale);
        }
        $names = [$author['name']];
        $postModel = new Post($this->pdo);
        $categoryModel = new Category($this->pdo);
        $total = $postModel->countPublishedByAuthor($locale, $names);
        $cards = [];
        foreach ($postModel->publishedByAuthor($locale, $names, 5) as $post) {
            $cats = $categoryModel->forPost((int) $post['id']);
            $cards[] = [
                'title' => $post['title'],
                'excerpt' => $post['excerpt'],
                'url' => Url::post($post['slug'], $locale),
                'pill' => $cats[0]['name'] ?? null,
                'published_at' => $post['published_at'],
            ];
        }

        $siteSettings = (new Setting($this->pdo))->allForLocale($locale);
        $siteDefaults = [
            'site_name' => $siteSettings['company_info']['name'] ?? 'DeVisIT',
            'base_url' => $this->config['app_url'],
            'default_seo' => $siteSettings['default_seo'] ?? [],
        ];
        $name = $author['name'];
        $role = $author['role'];
        $bio = $author['bio'];
        $path = Url::author($author['slug'], $locale);
        $seo = SeoResolver::resolve(
            ['title' => $name . ' · ' . $role, 'excerpt' => mb_strimwidth(trim(strip_tags($bio)), 0, 155, '…')],
            null,
            $siteDefaults,
            $path,
            Url::absolute($siteDefaults['base_url'], $author['photo']),
            'profile'
        );

        $person = [
            '@type' => 'Person',
            'name' => $name,
            'jobTitle' => $role,
            'image' => Url::absolute($siteDefaults['base_url'], $author['photo']),
            'url' => $seo['canonical'],
            'sameAs' => array_values(array_filter([$author['linkedin'] ?? ''])),
            'worksFor' => ['@type' => 'Organization', 'name' => $siteDefaults['site_name'], 'url' => $siteDefaults['base_url']],
        ];
        $schemaNodes = [
            SchemaBuilder::organization($siteSettings['company_info'] ?? [], $siteDefaults['base_url']),
            ['@type' => 'ProfilePage', 'url' => $seo['canonical'], 'name' => $seo['title'], 'mainEntity' => $person],
            SchemaBuilder::breadcrumbList([
                ['name' => 'Start', 'url' => $siteDefaults['base_url'] . Url::home($locale)],
                ['name' => 'Aktuelles', 'url' => $siteDefaults['base_url'] . Url::archive($locale)],
                ['name' => $name, 'url' => $seo['canonical']],
            ]),
        ];

        $context = SiteContext::build($this->pdo, $locale);
        View::render('blog/author', [
            'locale' => $locale,
            'seo' => $seo,
            'schemaHtml' => SchemaBuilder::render($schemaNodes, null),
            'nav' => $context['nav'],
            'siteSettings' => $context['siteSettings'],
            'bodyClass' => 'news-page author-page',
            'currentUrl' => $path,
            'translationUrl' => null,
            'author' => $author,
            'name' => $name,
            'role' => $role,
            'bio' => $bio,
            'cards' => $cards,
            'total' => $total,
            'allUrl' => Url::archive($locale) . '?author=' . rawurlencode($author['slug']),
        ]);
    }
}
