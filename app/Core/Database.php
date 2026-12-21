<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

/**
 * Thin PDO wrapper. Same interface regardless of driver (sqlite locally,
 * mysql/mariadb in production) — every query goes through prepared statements.
 */
final class Database
{
    private static ?PDO $connection = null;
    private static string $driver = 'sqlite';

    public static function connect(array $config): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $db = $config['db'];
        self::$driver = $db['driver'];

        if ($db['driver'] === 'mysql') {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $db['host'],
                $db['port'],
                $db['name'],
                $db['charset']
            );
            $pdo = new PDO($dsn, $db['user'], $db['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } else {
            $path = $db['sqlite_path'];
            $dir = dirname($path);
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $pdo = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $pdo->exec('PRAGMA foreign_keys = ON');
        }

        self::$connection = $pdo;
        return $pdo;
    }

    public static function driver(): string
    {
        return self::$driver;
    }

    /**
     * SQLite's "INSERT ... ON CONFLICT" and MySQL's "ON DUPLICATE KEY" differ,
     * so upsert-style calls go through this helper instead of raw SQL.
     */
    public static function isSqlite(): bool
    {
        return self::$driver === 'sqlite';
    }

    public static function reset(): void
    {
        self::$connection = null;
    }
}
