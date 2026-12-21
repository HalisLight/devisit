<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class ReusableBlock
{
    public function __construct(private PDO $pdo)
    {
    }

    public function all(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM reusable_blocks ORDER BY name ASC');
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $decoded = json_decode($row['data'], true);
            $row['data'] = json_last_error() === JSON_ERROR_NONE ? $decoded : [];
        }
        return $rows;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM reusable_blocks WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $decoded = json_decode($row['data'], true);
        $row['data'] = json_last_error() === JSON_ERROR_NONE ? $decoded : [];
        return $row;
    }

    public function create(string $name, string $type, array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'INSERT INTO reusable_blocks (name, type, data, created_at, updated_at) VALUES (:name, :type, :data, :created_at, :updated_at)'
        );
        $stmt->execute([
            'name' => $name,
            'type' => $type,
            'data' => json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $name, array $data): void
    {
        $stmt = $this->pdo->prepare('UPDATE reusable_blocks SET name = :name, data = :data, updated_at = :now WHERE id = :id');
        $stmt->execute([
            'name' => $name,
            'data' => json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'now' => gmdate('Y-m-d H:i:s'),
            'id' => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM reusable_blocks WHERE id = :id')->execute(['id' => $id]);
    }
}
