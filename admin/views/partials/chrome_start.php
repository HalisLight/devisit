<?php
use App\Auth\Csrf;
use App\Core\Url;
use App\Core\View;

/** Expected: $pageTitle (string), $activeNav (string key), $currentUser (array) */
$navItems = [
    'dashboard' => ['label' => 'Dashboard', 'url' => '/admin'],
    'posts' => ['label' => 'Blog posts', 'url' => '/admin/posts'],
    'pages' => ['label' => 'Pages', 'url' => '/admin/pages'],
    'categories' => ['label' => 'Categories', 'url' => '/admin/categories'],
    'tags' => ['label' => 'Tags', 'url' => '/admin/tags'],
    'media' => ['label' => 'Media library', 'url' => '/admin/media'],
    'reusable' => ['label' => 'Reusable blocks', 'url' => '/admin/reusable-blocks'],
    'redirects' => ['label' => 'Redirects', 'url' => '/admin/redirects'],
    'settings' => ['label' => 'Global settings', 'url' => '/admin/settings'],
    'seo' => ['label' => 'SEO & Schema', 'url' => '/admin/seo'],
    'sitemap' => ['label' => 'Sitemap & robots', 'url' => '/admin/sitemap-tools'],
    'users' => ['label' => 'Administrators', 'url' => '/admin/users'],
];
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= View::e($pageTitle ?? 'Admin') ?> | DeVisIT Admin</title>
<meta name="robots" content="noindex,nofollow">
<link rel="icon" href="<?= Url::asset('logos/devisit-x.png') ?>">
<link rel="stylesheet" href="<?= Url::asset('css/style.css') ?>">
<link rel="stylesheet" href="<?= Url::asset('css/admin.css') ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
  <aside class="admin-sidebar">
    <a class="admin-brand" href="/admin"><img src="<?= Url::asset('logos/devisit-logo.png') ?>" alt="DeVisIT"></a>
    <nav class="admin-nav">
      <?php foreach ($navItems as $key => $item): ?>
      <a href="<?= View::e($item['url']) ?>" class="<?= ($activeNav ?? '') === $key ? 'active' : '' ?>"><?= View::e($item['label']) ?></a>
      <?php endforeach; ?>
    </nav>
    <form method="post" action="/admin/logout" class="admin-logout-form">
      <?= Csrf::field() ?>
      <button type="submit" class="admin-logout-btn">Log out<?= !empty($currentUser['name']) ? ' (' . View::e($currentUser['name']) . ')' : '' ?></button>
    </form>
  </aside>
  <main class="admin-main">
    <?php if (!empty($flash)): ?><p class="notice admin-flash"><?= View::e($flash) ?></p><?php endif; ?>
