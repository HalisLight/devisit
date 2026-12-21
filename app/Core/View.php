<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Tiny template renderer. Templates are plain PHP files under /templates
 * (frontend) or /admin/views (admin). Each template is responsible for
 * including its own header/footer partials — there is no automatic layout
 * wrapping, which keeps the original site's monolithic-per-page markup
 * structure intact while still sharing partials via require.
 */
final class View
{
    private static string $templatesPath;
    private static string $adminViewsPath;

    public static function init(string $templatesPath, string $adminViewsPath): void
    {
        self::$templatesPath = rtrim($templatesPath, '/');
        self::$adminViewsPath = rtrim($adminViewsPath, '/');
    }

    public static function render(string $template, array $data = []): void
    {
        self::include(self::$templatesPath . '/' . $template . '.php', $data);
    }

    public static function renderAdmin(string $template, array $data = []): void
    {
        self::include(self::$adminViewsPath . '/' . $template . '.php', $data);
    }

    public static function partial(string $template, array $data = []): void
    {
        self::render($template, $data);
    }

    private static function include(string $file, array $data): void
    {
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: {$file}");
        }
        extract($data, EXTR_SKIP);
        require $file;
    }

    /** Escape for safe HTML output. */
    public static function e(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
