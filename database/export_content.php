<?php
declare(strict_types=1);

/**
 * CLI: exports all pages and posts (with their content blocks and SEO metadata)
 * to a single JSON file — a portable, human-readable snapshot of your content,
 * separate from a full database backup.
 *
 * Usage: php database/export_content.php > export.json
 */

require __DIR__ . '/../bootstrap.php';

use App\Core\Database;

$config = require __DIR__ . '/../config/config.php';
$pdo = Database::connect($config);

$export = ['exported_at' => gmdate('c'), 'pages' => [], 'posts' => []];

foreach ($pdo->query('SELECT * FROM pages')->fetchAll() as $page) {
    $blocks = $pdo->prepare('SELECT type, position, data, visible FROM content_blocks WHERE owner_type = \'page\' AND owner_id = :id ORDER BY position');
    $blocks->execute(['id' => $page['id']]);
    $seo = $pdo->prepare('SELECT * FROM seo_meta WHERE owner_type = \'page\' AND owner_id = :id');
    $seo->execute(['id' => $page['id']]);

    $export['pages'][] = [
        'page' => $page,
        'blocks' => $blocks->fetchAll(),
        'seo' => $seo->fetch() ?: null,
    ];
}

foreach ($pdo->query('SELECT * FROM posts')->fetchAll() as $post) {
    $blocks = $pdo->prepare('SELECT type, position, data, visible FROM content_blocks WHERE owner_type = \'post\' AND owner_id = :id ORDER BY position');
    $blocks->execute(['id' => $post['id']]);
    $seo = $pdo->prepare('SELECT * FROM seo_meta WHERE owner_type = \'post\' AND owner_id = :id');
    $seo->execute(['id' => $post['id']]);
    $cats = $pdo->prepare('SELECT c.name FROM categories c INNER JOIN post_categories pc ON pc.category_id = c.id WHERE pc.post_id = :id');
    $cats->execute(['id' => $post['id']]);
    $tags = $pdo->prepare('SELECT t.name FROM tags t INNER JOIN post_tags pt ON pt.tag_id = t.id WHERE pt.post_id = :id');
    $tags->execute(['id' => $post['id']]);

    $export['posts'][] = [
        'post' => $post,
        'blocks' => $blocks->fetchAll(),
        'seo' => $seo->fetch() ?: null,
        'categories' => array_column($cats->fetchAll(), 'name'),
        'tags' => array_column($tags->fetchAll(), 'name'),
    ];
}

echo json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
