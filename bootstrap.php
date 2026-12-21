<?php
declare(strict_types=1);

/**
 * Minimal PSR-4-style autoloader for the App\ namespace — no Composer dependency
 * needed for a project this size. Maps App\Foo\Bar -> app/Foo/Bar.php.
 */

spl_autoload_register(static function (string $class): void {
    // App\Foo\Bar -> app/Foo/Bar.php (on-disk folders are PascalCase, matching the namespace exactly).
    if (str_starts_with($class, 'App\\')) {
        $relative = substr($class, strlen('App\\'));
        $path = __DIR__ . '/app/' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($path)) {
            require $path;
        }
        return;
    }

    // Admin\Controllers\Foo -> admin/controllers/Foo.php (on-disk folders are lowercase;
    // only the class filename itself keeps its original case).
    if (str_starts_with($class, 'Admin\\')) {
        $relative = substr($class, strlen('Admin\\'));
        $segments = explode('\\', $relative);
        $className = array_pop($segments);
        $dirPath = implode('/', array_map(static fn ($s) => strtolower($s), $segments));
        $path = rtrim(__DIR__ . '/admin/' . $dirPath, '/') . '/' . $className . '.php';
        if (is_file($path)) {
            require $path;
        }
    }
});

date_default_timezone_set('UTC');
