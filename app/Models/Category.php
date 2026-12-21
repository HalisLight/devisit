<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class Category
{
    public function __construct(private PDO $pdo)
    {
    }

    public function all(string $locale): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM categories WHERE locale = :locale ORDER BY name ASC');
        $stmt->execute(['locale' => $locale]);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM categories WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function findBySlug(string $slug, string $locale): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM categories WHERE slug = :slug AND locale = :locale');
        $stmt->execute(['slug' => $slug, 'locale' => $locale]);
        return $stmt->fetch() ?: null;
    }

    public function slugExists(string $slug, string $locale, ?int $exceptId = null): bool
    {
        $sql = 'SELECT id FROM categories WHERE slug = :slug AND locale = :locale';
        $params = ['slug' => $slug, 'locale' => $locale];
        if ($exceptId !== null) {
            $sql .= ' AND id != :except_id';
            $params['except_id'] = $exceptId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetch();
    }

    public function create(string $name, string $slug, ?string $description, string $locale, ?string $translationGroupId): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO categories (name, slug, description, locale, translation_group_id) VALUES (:name, :slug, :description, :locale, :group)'
        );
        $stmt->execute(['name' => $name, 'slug' => $slug, 'description' => $description, 'locale' => $locale, 'group' => $translationGroupId]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $name, string $slug, ?string $description): void
    {
        $stmt = $this->pdo->prepare('UPDATE categories SET name = :name, slug = :slug, description = :description WHERE id = :id');
        $stmt->execute(['name' => $name, 'slug' => $slug, 'description' => $description, 'id' => $id]);
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM post_categories WHERE category_id = :id')->execute(['id' => $id]);
        $this->pdo->prepare('DELETE FROM categories WHERE id = :id')->execute(['id' => $id]);
    }

    public function forPost(int $postId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.* FROM categories c
             INNER JOIN post_categories pc ON pc.category_id = c.id
             WHERE pc.post_id = :post_id ORDER BY c.name ASC'
        );
        $stmt->execute(['post_id' => $postId]);
        return $stmt->fetchAll();
    }
}
