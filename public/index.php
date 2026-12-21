<?php
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\View;

$config = require __DIR__ . '/../config/config.php';

// --- Hardened session configuration -------------------------------------------------
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

session_name($config['session_name']);
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
session_start();

$pdo = Database::connect($config);
View::init($config['root_path'] . '/templates', $config['root_path'] . '/admin/views');

// Editorial assistant: cookieless page statistics and the weekly run (Mondays), both after the response.
\App\Assistant\Env::boot($config, $pdo);
register_shutdown_function(static function (): void {
    \App\Assistant\Analytics::track();
    if (\App\Assistant\Weekly::due()) {
        if (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();
        } elseif (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        \App\Assistant\Weekly::maybeRun();
    }
});

$router = new Router();
$context = [
    'config' => $config,
    'pdo' => $pdo,
    'router' => $router,
];

require __DIR__ . '/../routes/web.php';
require __DIR__ . '/../routes/admin.php';

$path = Request::path();
$method = Request::method();

if (!$router->dispatch($method, $path)) {
    // No direct route matched — check the redirect table before giving up.
    $redirect = \App\Services\RedirectService::resolve($pdo, $path);
    if ($redirect) {
        Response::redirect($redirect['to_path'], (int) $redirect['status_code']);
    }
    [$locale] = \App\Core\Locale::splitPath($path);
    Response::notFound($locale);
}
