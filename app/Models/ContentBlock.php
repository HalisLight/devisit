<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

/** Ordered content blocks belonging to a page or a post. */
final class ContentBlock
{
    public function __construct(private PDO $pdo)
    {
    }

    public function forOwner(string $ownerType, int $ownerId, bool $onlyVisible = false): array
    {
        $sql = 'SELECT * FROM content_blocks WHERE owner_type = :type AND owner_id = :id';
        if ($onlyVisible) {
            $sql .= ' AND visible = 1';
        }
        $sql .= ' ORDER BY position ASC, id ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['type' => $ownerType, 'id' => $ownerId]);

        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $decoded = json_decode($row['data'], true);
            $row['data'] = json_last_error() === JSON_ERROR_NONE ? $decoded : [];
        }
        return $rows;
    }

    public function add(string $ownerType, int $ownerId, string $type, array $data, int $position, bool $visible = true): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO content_blocks (owner_type, owner_id, type, position, data, visible, created_at, updated_at)
             VALUES (:type_, :owner_id, :block_type, :position, :data, :visible, :created_at, :updated_at)'
        );
        $now = gmdate('Y-m-d H:i:s');
        $stmt->execute([
            'type_' => $ownerType,
            'owner_id' => $ownerId,
            'block_type' => $type,
            'position' => $position,
            'data' => json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'visible' => $visible ? 1 : 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data, bool $visible): void
    {
        $stmt = $this->pdo->prepare('UPDATE content_blocks SET data = :data, visible = :visible, updated_at = :now WHERE id = :id');
        $stmt->execute([
            'data' => json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'visible' => $visible ? 1 : 0,
            'now' => gmdate('Y-m-d H:i:s'),
            'id' => $id,
        ]);
    }

    public function reorder(array $orderedIds): void
    {
        $stmt = $this->pdo->prepare('UPDATE content_blocks SET position = :position WHERE id = :id');
        foreach ($orderedIds as $position => $id) {
            $stmt->execute(['position' => $position, 'id' => (int) $id]);
        }
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM content_blocks WHERE id = :id')->execute(['id' => $id]);
    }

    public function deleteAllForOwner(string $ownerType, int $ownerId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM content_blocks WHERE owner_type = :type AND owner_id = :id');
        $stmt->execute(['type' => $ownerType, 'id' => $ownerId]);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM content_blocks WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $decoded = json_decode($row['data'], true);
        $row['data'] = json_last_error() === JSON_ERROR_NONE ? $decoded : [];
        return $row;
    }
}
