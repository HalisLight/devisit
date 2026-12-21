<?php
declare(strict_types=1);

namespace App\Assistant;

use App\Core\Database;
use PDO;

/**
 * Small query helpers for the assistant's own tables (prefix ax_). Works on SQLite (local)
 * and MySQL/MariaDB (production): no dialect-specific upserts, each named parameter used once.
 */
final class Db
{
    public static function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    public static function run(string $sql, array $params = []): \PDOStatement
    {
        $stmt = Env::pdo()->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . ltrim((string) $k, ':'), $v, is_int($v) ? PDO::PARAM_INT : (is_null($v) ? PDO::PARAM_NULL : PDO::PARAM_STR));
        }
        $stmt->execute();
        return $stmt;
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function value(string $sql, array $params = []): mixed
    {
        $v = self::run($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    /** Insert a row and return its id. */
    public static function insert(string $table, array $row): int
    {
        $cols = array_keys($row);
        $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_map(static fn ($c) => ':' . $c, $cols)) . ')';
        self::run($sql, $row);
        return (int) Env::pdo()->lastInsertId();
    }

    public static function update(string $table, array $set, string $where, array $whereParams): void
    {
        $parts = [];
        $params = [];
        foreach ($set as $k => $v) {
            $parts[] = "{$k} = :set_{$k}";
            $params['set_' . $k] = $v;
        }
        self::run('UPDATE ' . $table . ' SET ' . implode(', ', $parts) . ' WHERE ' . $where, $params + $whereParams);
    }

    /** Key/value store (ax_meta) for small state such as the last weekly run. */
    public static function meta(string $key, ?string $value = null): ?string
    {
        if ($value === null) {
            $v = self::value('SELECT v FROM ax_meta WHERE k = :k', ['k' => $key]);
            return $v === null ? null : (string) $v;
        }
        if (self::value('SELECT k FROM ax_meta WHERE k = :k', ['k' => $key]) !== null) {
            self::run('UPDATE ax_meta SET v = :v WHERE k = :k', ['v' => $value, 'k' => $key]);
        } else {
            self::insert('ax_meta', ['k' => $key, 'v' => $value]);
        }
        return $value;
    }

    public static function isSqlite(): bool
    {
        return Database::isSqlite();
    }

    public static function token(int $bytes = 18): string
    {
        return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
    }
}
