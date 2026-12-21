<?php
declare(strict_types=1);

namespace App\Assistant;

use App\Core\Database;
use PDO;

/**
 * Shared state for the Telegram editorial assistant: config, secrets and the PDO handle.
 *
 * Secrets (bot token, webhook secret, OpenAI key, guide token) live in a KEY=VALUE file
 * outside the web root, never in the repo or in .env.
 */
final class Env
{
    private static array $config = [];
    private static array $secrets = [];
    private static ?PDO $pdo = null;

    public static function boot(array $config, ?PDO $pdo = null): void
    {
        self::$config = $config;
        self::$pdo = $pdo ?? Database::connect($config);
        self::$secrets = [];
        $file = $config['assistant_secrets'] ?? '';
        if ($file !== '' && is_file($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                if (preg_match('/^\s*([A-Z0-9_]+)\s*=\s*(.*?)\s*$/', $line, $m)) {
                    self::$secrets[$m[1]] = trim($m[2], "\"'");
                }
            }
        }
    }

    private static float $lastUse = 0.0;

    /**
     * The database connection. Production MySQL drops connections that sit idle while an AI
     * call runs (1-2 minutes): after a pause, check the connection and open a new one if needed.
     */
    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            throw new \RuntimeException('Assistant not booted');
        }
        $now = microtime(true);
        if (self::$lastUse > 0 && $now - self::$lastUse > 15 && !Database::isSqlite()) {
            try {
                @self::$pdo->query('SELECT 1');
            } catch (\PDOException) {
                $db = self::$config['db'];
                self::$pdo = new PDO(
                    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $db['host'], $db['port'], $db['name'], $db['charset']),
                    $db['user'],
                    $db['password'],
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
                );
            }
        }
        self::$lastUse = $now;
        return self::$pdo;
    }

    public static function secret(string $key, string $default = ''): string
    {
        $v = self::$secrets[$key] ?? getenv($key);
        return is_string($v) && $v !== '' ? $v : $default;
    }

    public static function config(string $key, mixed $default = null): mixed
    {
        return self::$config[$key] ?? $default;
    }

    public static function siteUrl(): string
    {
        return rtrim((string) (self::$config['app_url'] ?? 'http://localhost:8000'), '/');
    }

    public static function storageDir(): string
    {
        $dir = rtrim((string) (self::$config['storage_path'] ?? sys_get_temp_dir()), '/') . '/assistant';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    /** True when the current author's bot has a token and a webhook secret. */
    public static function configured(): bool
    {
        return Author::secret('TELEGRAM_BOT_TOKEN') !== '' && Author::secret('TELEGRAM_WEBHOOK_SECRET') !== '';
    }
}
