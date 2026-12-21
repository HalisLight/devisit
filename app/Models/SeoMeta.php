<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

/** Polymorphic SEO metadata, one row per (owner_type, owner_id). */
final class SeoMeta
{
    public function __construct(private PDO $pdo)
    {
    }

    public function find(string $ownerType, int $ownerId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM seo_meta WHERE owner_type = :type AND owner_id = :id');
        $stmt->execute(['type' => $ownerType, 'id' => $ownerId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Upsert. $data keys map directly to seo_meta columns (all optional / nullable).
     */
    public function save(string $ownerType, int $ownerId, array $data): void
    {
        $existing = $this->find($ownerType, $ownerId);

        $fields = [
            'meta_title', 'meta_description', 'canonical_url',
            'robots_index', 'robots_follow',
            'og_title', 'og_description', 'og_image_id',
            'twitter_title', 'twitter_description', 'twitter_image_id',
            'focus_keyword', 'breadcrumb_title',
            'schema_enabled', 'schema_type', 'custom_jsonld',
        ];

        $values = [];
        foreach ($fields as $field) {
            $values[$field] = array_key_exists($field, $data) ? $data[$field] : ($existing[$field] ?? null);
        }

        if ($existing) {
            $set = implode(', ', array_map(static fn ($f) => "{$f} = :{$f}", $fields));
            $stmt = $this->pdo->prepare("UPDATE seo_meta SET {$set} WHERE owner_type = :owner_type AND owner_id = :owner_id");
            $stmt->execute([...$values, 'owner_type' => $ownerType, 'owner_id' => $ownerId]);
        } else {
            $columns = array_merge(['owner_type', 'owner_id'], $fields);
            $placeholders = implode(', ', array_map(static fn ($f) => ":{$f}", $columns));
            $stmt = $this->pdo->prepare(
                'INSERT INTO seo_meta (' . implode(', ', $columns) . ') VALUES (' . $placeholders . ')'
            );
            $stmt->execute([...$values, 'owner_type' => $ownerType, 'owner_id' => $ownerId]);
        }
    }

    public function delete(string $ownerType, int $ownerId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM seo_meta WHERE owner_type = :type AND owner_id = :id');
        $stmt->execute(['type' => $ownerType, 'id' => $ownerId]);
    }

    /** Duplicate-detection helper for the admin SEO audit view. */
    public function findDuplicates(string $column): array
    {
        $allowed = ['meta_title', 'meta_description', 'canonical_url'];
        if (!in_array($column, $allowed, true)) {
            throw new \InvalidArgumentException('Invalid column for duplicate check');
        }
        $stmt = $this->pdo->query(
            "SELECT {$column}, COUNT(*) AS c FROM seo_meta WHERE {$column} IS NOT NULL AND {$column} != ''
             GROUP BY {$column} HAVING COUNT(*) > 1"
        );
        return $stmt->fetchAll();
    }
}
