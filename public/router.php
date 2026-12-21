<?php
declare(strict_types=1);

/**
 * Router script for PHP's built-in development server ONLY.
 * Usage: php -S localhost:8000 -t public public/router.php
 *
 * Apache (.htaccess) and nginx (try_files) already serve existing static
 * files directly without touching PHP — the built-in server does not do
 * this automatically when a router script is given, so we do it here:
 * return false to let the built-in server fall back to its default static
 * file handling for anything that exists on disk.
 */

$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
