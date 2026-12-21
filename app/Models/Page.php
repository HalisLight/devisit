<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class Page
{
    public function __construct(private PDO $pdo)
    {
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM pages WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function findBySlug(string $slug, string $locale): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM pages WHERE slug = :slug AND locale = :locale');
        $stmt->execute(['slug' => $slug, 'locale' => $locale]);
        return $stmt->fetch() ?: null;
    }

    public function findPublishedBySlug(string $slug, string $locale): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM pages WHERE slug = :slug AND locale = :locale AND status = 'published'");
        $stmt->execute(['slug' => $slug, 'locale' => $locale]);
        return $stmt->fetch() ?: null;
    }

    public function slugExists(string $slug, string $locale, ?int $exceptId = null): bool
    {
        $sql = 'SELECT id FROM pages WHERE slug = :slug AND locale = :locale';
        $params = ['slug' => $slug, 'locale' => $locale];
        if ($exceptId !== null) {
            $sql .= ' AND id != :except_id';
            $params['except_id'] = $exceptId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetch();
    }

    public function all(?string $locale = null): array
    {
        if ($locale) {
            $stmt = $this->pdo->prepare('SELECT * FROM pages WHERE locale = :locale ORDER BY title ASC');
            $stmt->execute(['locale' => $locale]);
        } else {
            $stmt = $this->pdo->query('SELECT * FROM pages ORDER BY title ASC');
        }
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'INSERT INTO pages (slug, title, template, status, locale, translation_group_id, is_system, published_at, created_at, updated_at)
             VALUES (:slug, :title, :template, :status, :locale, :translation_group_id, :is_system, :published_at, :created_at, :updated_at)'
        );
        $stmt->execute([
            'slug' => $data['slug'],
            'title' => $data['title'],
            'template' => $data['template'] ?? 'default',
            'status' => $data['status'] ?? 'draft',
            'locale' => $data['locale'] ?? 'de',
            'translation_group_id' => $data['translation_group_id'] ?? null,
            'is_system' => !empty($data['is_system']) ? 1 : 0,
            'published_at' => $data['published_at'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE pages SET slug = :slug, title = :title, template = :template, status = :status,
                translation_group_id = :translation_group_id, published_at = :published_at, updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->execute([
            'slug' => $data['slug'],
            'title' => $data['title'],
            'template' => $data['template'] ?? 'default',
            'status' => $data['status'] ?? 'draft',
            'translation_group_id' => $data['translation_group_id'] ?? null,
            'published_at' => $data['published_at'] ?? null,
            'updated_at' => gmdate('Y-m-d H:i:s'),
            'id' => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $page = $this->find($id);
        if (!$page || (int) $page['is_system'] === 1) {
            return false; // the original 8 site pages cannot be deleted, only unpublished/edited
        }
        $this->pdo->prepare('DELETE FROM content_blocks WHERE owner_type = :type AND owner_id = :id')->execute(['type' => 'page', 'id' => $id]);
        $this->pdo->prepare('DELETE FROM seo_meta WHERE owner_type = :type AND owner_id = :id')->execute(['type' => 'page', 'id' => $id]);
        $this->pdo->prepare('DELETE FROM media_usage WHERE owner_type = :type AND owner_id = :id')->execute(['type' => 'page', 'id' => $id]);
        $this->pdo->prepare('DELETE FROM pages WHERE id = :id')->execute(['id' => $id]);
        return true;
    }

    public function findTranslation(string $translationGroupId, string $targetLocale, int $exceptId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM pages WHERE translation_group_id = :group AND locale = :locale AND id != :except_id'
        );
        $stmt->execute(['group' => $translationGroupId, 'locale' => $targetLocale, 'except_id' => $exceptId]);
        return $stmt->fetch() ?: null;
    }
}
