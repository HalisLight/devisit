<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class Tag
{
    public function __construct(private PDO $pdo)
    {
    }

    public function all(string $locale): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM tags WHERE locale = :locale ORDER BY name ASC');
        $stmt->execute(['locale' => $locale]);
        return $stmt->fetchAll();
    }

    public function findBySlug(string $slug, string $locale): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM tags WHERE slug = :slug AND locale = :locale');
        $stmt->execute(['slug' => $slug, 'locale' => $locale]);
        return $stmt->fetch() ?: null;
    }

    public function slugExists(string $slug, string $locale, ?int $exceptId = null): bool
    {
        $sql = 'SELECT id FROM tags WHERE slug = :slug AND locale = :locale';
        $params = ['slug' => $slug, 'locale' => $locale];
        if ($exceptId !== null) {
            $sql .= ' AND id != :except_id';
            $params['except_id'] = $exceptId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetch();
    }

    /** Find-or-create by name (used when an editor types a new tag name inline). */
    public function findOrCreate(string $name, string $locale): int
    {
        $slug = \App\Support\Slug::make($name, $locale);
        $slug = \App\Support\Slug::unique($slug, fn ($s) => $this->slugExists($s, $locale));

        $existing = $this->pdo->prepare('SELECT id FROM tags WHERE name = :name AND locale = :locale');
        $existing->execute(['name' => $name, 'locale' => $locale]);
        $row = $existing->fetch();
        if ($row) {
            return (int) $row['id'];
        }

        $stmt = $this->pdo->prepare('INSERT INTO tags (name, slug, locale) VALUES (:name, :slug, :locale)');
        $stmt->execute(['name' => $name, 'slug' => $slug, 'locale' => $locale]);
        return (int) $this->pdo->lastInsertId();
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM post_tags WHERE tag_id = :id')->execute(['id' => $id]);
        $this->pdo->prepare('DELETE FROM tags WHERE id = :id')->execute(['id' => $id]);
    }

    public function forPost(int $postId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.* FROM tags t
             INNER JOIN post_tags pt ON pt.tag_id = t.id
             WHERE pt.post_id = :post_id ORDER BY t.name ASC'
        );
        $stmt->execute(['post_id' => $postId]);
        return $stmt->fetchAll();
    }
}
