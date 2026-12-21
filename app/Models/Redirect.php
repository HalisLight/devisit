<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class Redirect
{
    public function __construct(private PDO $pdo)
    {
    }

    public function all(): array
    {
        return $this->pdo->query('SELECT * FROM redirects ORDER BY created_at DESC')->fetchAll();
    }

    public function findByFromPath(string $path): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM redirects WHERE from_path = :path');
        $stmt->execute(['path' => $path]);
        return $stmt->fetch() ?: null;
    }

    public function create(string $from, string $to, int $status = 301): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO redirects (from_path, to_path, status_code, created_at) VALUES (:from, :to, :status, :now)');
        $stmt->execute(['from' => $from, 'to' => $to, 'status' => $status, 'now' => gmdate('Y-m-d H:i:s')]);
        return (int) $this->pdo->lastInsertId();
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM redirects WHERE id = :id')->execute(['id' => $id]);
    }
}
