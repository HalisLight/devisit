<?php
declare(strict_types=1);

/**
 * Admin routes. This file is included from public/index.php, where $router,
 * $pdo and $config are already defined in scope.
 *
 * Every route except /admin/login is guarded by requireAdminAuth() below.
 */

use Admin\Controllers\AuthController;
use Admin\Controllers\BlockController;
use Admin\Controllers\CategoryController;
use Admin\Controllers\DashboardController;
use Admin\Controllers\MediaController;
use Admin\Controllers\PageController;
use Admin\Controllers\PostController;
use Admin\Controllers\RedirectController;
use Admin\Controllers\ReusableBlockController;
use Admin\Controllers\SeoOverviewController;
use Admin\Controllers\SettingsController;
use Admin\Controllers\SitemapToolsController;
use Admin\Controllers\TagController;
use Admin\Controllers\UserController;
use App\Auth\Auth;
use App\Core\Response;

$requireAdminAuth = static function () use ($pdo): void {
    (new Auth($pdo))->requireLogin();
};

$router->get('/admin/login', function () use ($pdo) {
    (new AuthController($pdo))->showLogin();
});
$router->post('/admin/login', function () use ($pdo) {
    (new AuthController($pdo))->login();
});
$router->post('/admin/logout', function () use ($pdo) {
    (new AuthController($pdo))->logout();
});

$router->get('/admin', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new DashboardController($pdo))->index();
});

$router->get('/admin/media', function () use ($pdo, $config, $requireAdminAuth) {
    $requireAdminAuth();
    (new MediaController($pdo, $config))->index();
});
$router->post('/admin/media/upload', function () use ($pdo, $config, $requireAdminAuth) {
    $requireAdminAuth();
    (new MediaController($pdo, $config))->upload();
});
$router->post('/admin/media/{id}/update', function (array $args) use ($pdo, $config, $requireAdminAuth) {
    $requireAdminAuth();
    (new MediaController($pdo, $config))->update((int) $args['id']);
});
$router->post('/admin/media/{id}/delete', function (array $args) use ($pdo, $config, $requireAdminAuth) {
    $requireAdminAuth();
    (new MediaController($pdo, $config))->delete((int) $args['id']);
});

$router->post('/admin/blocks/{ownerType}/{ownerId}/add', function (array $args) use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new BlockController($pdo))->add($args['ownerType'], (int) $args['ownerId']);
});
$router->post('/admin/blocks/{id}/update', function (array $args) use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new BlockController($pdo))->update((int) $args['id']);
});
$router->post('/admin/blocks/{id}/delete', function (array $args) use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new BlockController($pdo))->delete((int) $args['id']);
});
$router->post('/admin/blocks/{id}/move-up', function (array $args) use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new BlockController($pdo))->move((int) $args['id'], 'up');
});
$router->post('/admin/blocks/{id}/move-down', function (array $args) use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new BlockController($pdo))->move((int) $args['id'], 'down');
});

$router->get('/admin/posts', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new PostController($pdo))->index();
});
$router->get('/admin/posts/new', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new PostController($pdo))->create();
});
$router->post('/admin/posts', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new PostController($pdo))->store();
});
$router->get('/admin/posts/{id}/edit', function (array $args) use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new PostController($pdo))->edit((int) $args['id']);
});
$router->post('/admin/posts/{id}', function (array $args) use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new PostController($pdo))->update((int) $args['id']);
});
$router->post('/admin/posts/{id}/delete', function (array $args) use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new PostController($pdo))->delete((int) $args['id']);
});

$router->get('/admin/categories', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new CategoryController($pdo))->index();
});
$router->post('/admin/categories', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new CategoryController($pdo))->create();
});
$router->post('/admin/categories/{id}/delete', function (array $args) use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new CategoryController($pdo))->delete((int) $args['id']);
});

$router->get('/admin/tags', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new TagController($pdo))->index();
});
$router->post('/admin/tags/{id}/delete', function (array $args) use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new TagController($pdo))->delete((int) $args['id']);
});

$router->get('/admin/pages', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new PageController($pdo))->index();
});
$router->get('/admin/pages/new', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new PageController($pdo))->create();
});
$router->post('/admin/pages', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new PageController($pdo))->store();
});
$router->get('/admin/pages/{id}/edit', function (array $args) use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new PageController($pdo))->edit((int) $args['id']);
});
$router->post('/admin/pages/{id}', function (array $args) use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new PageController($pdo))->update((int) $args['id']);
});
$router->post('/admin/pages/{id}/delete', function (array $args) use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new PageController($pdo))->delete((int) $args['id']);
});

$router->get('/admin/redirects', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new RedirectController($pdo))->index();
});
$router->post('/admin/redirects', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new RedirectController($pdo))->create();
});
$router->post('/admin/redirects/{id}/delete', function (array $args) use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new RedirectController($pdo))->delete((int) $args['id']);
});

$router->get('/admin/sitemap-tools', function () use ($pdo, $config, $requireAdminAuth) {
    $requireAdminAuth();
    (new SitemapToolsController($pdo, $config))->index();
});

$router->get('/admin/settings', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new SettingsController($pdo))->index();
});
$router->post('/admin/settings', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new SettingsController($pdo))->update();
});

$router->get('/admin/seo', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new SeoOverviewController($pdo))->index();
});

$router->get('/admin/reusable-blocks', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new ReusableBlockController($pdo))->index();
});
$router->post('/admin/reusable-blocks', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new ReusableBlockController($pdo))->create();
});
$router->post('/admin/reusable-blocks/{id}/delete', function (array $args) use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new ReusableBlockController($pdo))->delete((int) $args['id']);
});
$router->get('/admin/reusable-blocks/{id}/edit', function (array $args) use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new ReusableBlockController($pdo))->edit((int) $args['id']);
});
$router->post('/admin/reusable-blocks/{id}/update', function (array $args) use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new ReusableBlockController($pdo))->update((int) $args['id']);
});

$router->get('/admin/users', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new UserController($pdo))->index();
});
$router->post('/admin/users', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new UserController($pdo))->create();
});
$router->post('/admin/users/change-password', function () use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new UserController($pdo))->changePassword();
});
$router->post('/admin/users/{id}/delete', function (array $args) use ($pdo, $requireAdminAuth) {
    $requireAdminAuth();
    (new UserController($pdo))->delete((int) $args['id']);
});
