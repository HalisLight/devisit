<?php
declare(strict_types=1);

/**
 * Loads .env (if present) into a config array. No external dependency —
 * a tiny parser is enough for KEY=VALUE lines with optional # comments.
 */

$root = dirname(__DIR__);
$envPath = $root . '/.env';
$env = [];

if (is_file($envPath)) {
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (!str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $env[trim($key)] = trim($value);
    }
}

$get = static function (string $key, $default = null) use ($env) {
    return $env[$key] ?? $default;
};

return [
    'app_env'   => $get('APP_ENV', 'local'),
    'app_debug' => filter_var($get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
    // Empty APP_URL: use the address the site is being visited at (handy on a temporary
    // host address before the domain moves). Set it to https://www.devisit.de once live.
    'app_url'   => rtrim((string) ($get('APP_URL', '') ?: (PHP_SAPI === 'cli' || empty($_SERVER['HTTP_HOST'])
        ? 'http://localhost:8000'
        : ((($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'https' : 'http')
            . '://' . preg_replace('/[^A-Za-z0-9.\-:]/', '', (string) $_SERVER['HTTP_HOST']))), '/'),
    'app_key'   => $get('APP_KEY', ''),

    'db' => [
        'driver'      => $get('DB_DRIVER', 'sqlite'),
        'sqlite_path' => $root . '/' . ltrim((string) $get('DB_SQLITE_PATH', 'database/devisit.sqlite'), '/'),
        'host'        => $get('DB_HOST', '127.0.0.1'),
        'port'        => $get('DB_PORT', '3306'),
        'name'        => $get('DB_NAME', 'devisit_cms'),
        'user'        => $get('DB_USER', ''),
        'password'    => $get('DB_PASSWORD', ''),
        'charset'     => $get('DB_CHARSET', 'utf8mb4'),
    ],

    'session_name' => $get('SESSION_NAME', 'devisit_admin_session'),

    'default_locale'    => $get('DEFAULT_LOCALE', 'de'),
    'supported_locales' => array_filter(array_map('trim', explode(',', (string) $get('SUPPORTED_LOCALES', 'de')))),

    'upload_max_bytes' => (int) $get('UPLOAD_MAX_BYTES', 8388608),

    // Telegram editorial assistant: secrets file outside the web root (chmod 600).
    'assistant_secrets' => (string) $get('ASSISTANT_SECRETS', $root . '/storage/assistant/secrets.env'),

    'root_path'   => $root,
    'public_path' => $root . '/public',
    'storage_path'=> $root . '/storage',
    'uploads_path'=> $root . '/public/uploads',
];
