<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class Media
{
    public function __construct(private PDO $pdo)
    {
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM media WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function all(int $limit = 200, int $offset = 0): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM media ORDER BY created_at DESC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO media (filename, path, webp_path, mime, size, width, height, alt, title, caption, created_by, created_at)
             VALUES (:filename, :path, :webp_path, :mime, :size, :width, :height, :alt, :title, :caption, :created_by, :created_at)'
        );
        $stmt->execute([
            'filename' => $data['filename'],
            'path' => $data['path'],
            'webp_path' => $data['webp_path'] ?? null,
            'mime' => $data['mime'],
            'size' => $data['size'],
            'width' => $data['width'] ?? null,
            'height' => $data['height'] ?? null,
            'alt' => $data['alt'] ?? '',
            'title' => $data['title'] ?? '',
            'caption' => $data['caption'] ?? null,
            'created_by' => $data['created_by'] ?? null,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updateMeta(int $id, string $alt, string $title, ?string $caption): void
    {
        $stmt = $this->pdo->prepare('UPDATE media SET alt = :alt, title = :title, caption = :caption WHERE id = :id');
        $stmt->execute(['alt' => $alt, 'title' => $title, 'caption' => $caption, 'id' => $id]);
    }

    public function isInUse(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) AS c FROM media_usage WHERE media_id = :id');
        $stmt->execute(['id' => $id]);
        return ((int) $stmt->fetch()['c']) > 0;
    }

    public function delete(int $id): bool
    {
        if ($this->isInUse($id)) {
            return false;
        }
        $stmt = $this->pdo->prepare('DELETE FROM media WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return true;
    }

    /** Record that owner_type/owner_id/field references this media item (delete-protection). */
    public function markUsage(int $mediaId, string $ownerType, int $ownerId, string $field): void
    {
        // SQLite and MySQL use different "insert, ignore if it already exists" syntax, and MySQL's
        // native prepares validate syntax at prepare() time (not execute time), so this must be
        // chosen upfront rather than caught after prepare() — a try/prepare/catch here would throw
        // before the fallback ever ran.
        $sql = \App\Core\Database::isSqlite()
            ? 'INSERT INTO media_usage (media_id, owner_type, owner_id, field) VALUES (:media_id, :owner_type, :owner_id, :field) ON CONFLICT DO NOTHING'
            : 'INSERT IGNORE INTO media_usage (media_id, owner_type, owner_id, field) VALUES (:media_id, :owner_type, :owner_id, :field)';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['media_id' => $mediaId, 'owner_type' => $ownerType, 'owner_id' => $ownerId, 'field' => $field]);
    }

    public function clearUsageFor(string $ownerType, int $ownerId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM media_usage WHERE owner_type = :owner_type AND owner_id = :owner_id');
        $stmt->execute(['owner_type' => $ownerType, 'owner_id' => $ownerId]);
    }
}
