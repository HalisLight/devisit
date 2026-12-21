<?php
declare(strict_types=1);

/**
 * Public (frontend) routes. Included from public/index.php where $router,
 * $pdo and $config are already defined in scope.
 *
 * German only, no language prefix.
 */

use App\Controllers\AssistantController;
use App\Controllers\StudioController;
use App\Controllers\AuthorController;
use App\Controllers\BlogController;
use App\Controllers\ContactController;
use App\Controllers\PageController;
use App\Controllers\SeoFilesController;

$router->get('/sitemap.xml', function () use ($pdo, $config) {
    (new SeoFilesController($pdo, $config))->sitemap();
});
$router->get('/robots.txt', function () use ($pdo, $config) {
    (new SeoFilesController($pdo, $config))->robots();
});
$router->get('/llms.txt', function () use ($pdo, $config) {
    (new SeoFilesController($pdo, $config))->llms();
});
$router->get('/llms-full.txt', function () use ($pdo, $config) {
    (new SeoFilesController($pdo, $config))->llmsFull();
});

// Telegram editorial assistant (one bot per author), secret-link previews, private guide.
$router->post('/assistant/telegram/{author}', function (array $args) use ($pdo, $config) {
    (new AssistantController($pdo, $config))->webhook($args['author']);
});
$router->get('/assistant/preview/{token}', function (array $args) use ($pdo, $config) {
    (new AssistantController($pdo, $config))->preview($args['token']);
});
$router->get('/assistant/guide/{token}/{author}', function (array $args) use ($pdo, $config) {
    (new AssistantController($pdo, $config))->guide($args['token'], $args['author']);
});

// Studio: the editorial assistant as an installable web app (PWA), private, never indexed.
$router->get('/studio', function () use ($pdo, $config) {
    (new StudioController($pdo, $config))->app();
});
$router->get('/studio/manifest.webmanifest', function () use ($pdo, $config) {
    (new StudioController($pdo, $config))->manifest();
});
$router->get('/studio/sw.js', function () use ($pdo, $config) {
    (new StudioController($pdo, $config))->serviceWorker();
});
$router->get('/studio/join/{token}', function (array $args) use ($pdo, $config) {
    (new StudioController($pdo, $config))->join($args['token']);
});
$router->post('/studio/join/{token}', function (array $args) use ($pdo, $config) {
    (new StudioController($pdo, $config))->joinPost($args['token']);
});
foreach (['get' => 'GET', 'post' => 'POST'] as $fn => $verb) {
    $router->{$fn}('/studio/api/{a}', function (array $args) use ($pdo, $config, $verb) {
        (new StudioController($pdo, $config))->api($verb, $args['a']);
    });
    $router->{$fn}('/studio/api/{a}/{b}', function (array $args) use ($pdo, $config, $verb) {
        (new StudioController($pdo, $config))->api($verb, $args['a'], $args['b']);
    });
    $router->{$fn}('/studio/api/{a}/{b}/{c}', function (array $args) use ($pdo, $config, $verb) {
        (new StudioController($pdo, $config))->api($verb, $args['a'], $args['b'], $args['c']);
    });
}
$router->get('/studio/guide/{token}/{author}', function (array $args) use ($pdo, $config) {
    (new StudioController($pdo, $config))->guide($args['token'], $args['author']);
});

// Pages keep the addresses of the former static site (/leistungen.html). The clean form
// (/leistungen) and /index.html redirect there permanently, so there is one URL per page.
$systemPageSlugs = ['leistungen', 'unternehmen', 'kontakt', 'impressum', 'datenschutz'];
$locale = 'de';

$router->get('/', function () use ($pdo, $config, $locale) {
    (new PageController($pdo, $config))->show($locale, 'home');
});
$router->get('/index.html', function () {
    \App\Core\Response::redirect('/', 301);
});

foreach ($systemPageSlugs as $slug) {
    $router->get('/' . $slug . '.html', function () use ($pdo, $config, $locale, $slug) {
        (new PageController($pdo, $config))->show($locale, $slug);
    });
    $router->get('/' . $slug, function () use ($slug) {
        \App\Core\Response::redirect('/' . $slug . '.html', 301);
    });
}

// News ("Aktuelles"): archive, articles, author pages.
$router->get('/aktuelles', function () use ($pdo, $config, $locale) {
    (new BlogController($pdo, $config))->archive($locale);
});
$router->get('/aktuelles/{slug}', function (array $args) use ($pdo, $config, $locale) {
    (new BlogController($pdo, $config))->single($locale, $args['slug']);
});
$router->get('/autoren/{slug}', function (array $args) use ($pdo, $config, $locale) {
    (new AuthorController($pdo, $config))->show($locale, $args['slug']);
});
