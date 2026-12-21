<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class Post
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * There is no cron in this stack, so "scheduled" posts are promoted to
     * "published" lazily: every archive load and every admin list load calls
     * this first. It's cheap (one UPDATE ... WHERE) and keeps behaviour correct
     * without requiring server cron access.
     */
    public function publishDuePosts(): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE posts SET status = 'published', published_at = scheduled_at
             WHERE status = 'scheduled' AND scheduled_at <= :now"
        );
        $stmt->execute(['now' => gmdate('Y-m-d H:i:s')]);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM posts WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function findBySlug(string $slug, string $locale): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM posts WHERE slug = :slug AND locale = :locale');
        $stmt->execute(['slug' => $slug, 'locale' => $locale]);
        return $stmt->fetch() ?: null;
    }

    public function slugExists(string $slug, string $locale, ?int $exceptId = null): bool
    {
        $sql = 'SELECT id FROM posts WHERE slug = :slug AND locale = :locale';
        $params = ['slug' => $slug, 'locale' => $locale];
        if ($exceptId !== null) {
            $sql .= ' AND id != :except_id';
            $params['except_id'] = $exceptId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetch();
    }

    public function published(string $locale, int $limit = 20, int $offset = 0): array
    {
        $this->publishDuePosts();
        $stmt = $this->pdo->prepare(
            "SELECT * FROM posts WHERE locale = :locale AND status = 'published' AND published_at <= :now
             ORDER BY published_at DESC LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':locale', $locale);
        $stmt->bindValue(':now', gmdate('Y-m-d H:i:s'));
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Published posts by one author (matched on the display name, EN or AR spelling). */
    public function publishedByAuthor(string $locale, array $names, int $limit = 20, int $offset = 0): array
    {
        $this->publishDuePosts();
        [$in, $params] = self::nameParams($names);
        $stmt = $this->pdo->prepare(
            "SELECT * FROM posts WHERE locale = :locale AND status = 'published' AND published_at <= :now AND author_name_override IN ({$in})
             ORDER BY published_at DESC LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':locale', $locale);
        $stmt->bindValue(':now', gmdate('Y-m-d H:i:s'));
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countPublishedByAuthor(string $locale, array $names): int
    {
        $this->publishDuePosts();
        [$in, $params] = self::nameParams($names);
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) AS c FROM posts WHERE locale = :locale AND status = 'published' AND published_at <= :now AND author_name_override IN ({$in})"
        );
        $stmt->execute(['locale' => $locale, 'now' => gmdate('Y-m-d H:i:s')] + $params);
        return (int) $stmt->fetch()['c'];
    }

    /** @return array{0: string, 1: array<string, string>} placeholders and values for IN (...) */
    private static function nameParams(array $names): array
    {
        $params = [];
        foreach (array_values($names) as $i => $n) {
            $params[":name{$i}"] = (string) $n;
        }
        return [implode(', ', array_keys($params)) ?: "''", $params];
    }

    public function countPublished(string $locale): int
    {
        $this->publishDuePosts();
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) AS c FROM posts WHERE locale = :locale AND status = 'published' AND published_at <= :now"
        );
        $stmt->execute(['locale' => $locale, 'now' => gmdate('Y-m-d H:i:s')]);
        return (int) $stmt->fetch()['c'];
    }

    /** @return array{rows: array, total: int} */
    public function listForAdmin(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $this->publishDuePosts();

        $where = [];
        $params = [];

        if (!empty($filters['locale'])) {
            $where[] = 'locale = :locale';
            $params['locale'] = $filters['locale'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(title LIKE :search OR slug LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) AS c FROM posts {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetch()['c'];

        $stmt = $this->pdo->prepare("SELECT * FROM posts {$whereSql} ORDER BY updated_at DESC LIMIT :limit OFFSET :offset");
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function countByStatus(): array
    {
        $this->publishDuePosts();
        $stmt = $this->pdo->query('SELECT status, COUNT(*) AS c FROM posts GROUP BY status');
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[$row['status']] = (int) $row['c'];
        }
        return $out;
    }

    public function create(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'INSERT INTO posts (slug, title, excerpt, author_id, author_name_override, featured_image_id,
                status, published_at, scheduled_at, locale, translation_group_id, created_at, updated_at)
             VALUES (:slug, :title, :excerpt, :author_id, :author_name_override, :featured_image_id,
                :status, :published_at, :scheduled_at, :locale, :translation_group_id, :created_at, :updated_at)'
        );
        $stmt->execute([
            'slug' => $data['slug'],
            'title' => $data['title'],
            'excerpt' => $data['excerpt'] ?? null,
            'author_id' => $data['author_id'] ?? null,
            'author_name_override' => $data['author_name_override'] ?? null,
            'featured_image_id' => $data['featured_image_id'] ?? null,
            'status' => $data['status'] ?? 'draft',
            'published_at' => $data['published_at'] ?? null,
            'scheduled_at' => $data['scheduled_at'] ?? null,
            'locale' => $data['locale'] ?? 'de',
            'translation_group_id' => $data['translation_group_id'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE posts SET slug = :slug, title = :title, excerpt = :excerpt, author_id = :author_id,
                author_name_override = :author_name_override, featured_image_id = :featured_image_id,
                status = :status, published_at = :published_at, scheduled_at = :scheduled_at,
                translation_group_id = :translation_group_id, updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->execute([
            'slug' => $data['slug'],
            'title' => $data['title'],
            'excerpt' => $data['excerpt'] ?? null,
            'author_id' => $data['author_id'] ?? null,
            'author_name_override' => $data['author_name_override'] ?? null,
            'featured_image_id' => $data['featured_image_id'] ?? null,
            'status' => $data['status'] ?? 'draft',
            'published_at' => $data['published_at'] ?? null,
            'scheduled_at' => $data['scheduled_at'] ?? null,
            'translation_group_id' => $data['translation_group_id'] ?? null,
            'updated_at' => gmdate('Y-m-d H:i:s'),
            'id' => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM post_categories WHERE post_id = :id')->execute(['id' => $id]);
        $this->pdo->prepare('DELETE FROM post_tags WHERE post_id = :id')->execute(['id' => $id]);
        $this->pdo->prepare('DELETE FROM post_related WHERE post_id = :id1 OR related_post_id = :id2')->execute(['id1' => $id, 'id2' => $id]);
        $this->pdo->prepare('DELETE FROM content_blocks WHERE owner_type = :type AND owner_id = :id')->execute(['type' => 'post', 'id' => $id]);
        $this->pdo->prepare('DELETE FROM seo_meta WHERE owner_type = :type AND owner_id = :id')->execute(['type' => 'post', 'id' => $id]);
        $this->pdo->prepare('DELETE FROM media_usage WHERE owner_type = :type AND owner_id = :id')->execute(['type' => 'post', 'id' => $id]);
        $this->pdo->prepare('DELETE FROM posts WHERE id = :id')->execute(['id' => $id]);
    }

    public function setCategories(int $postId, array $categoryIds): void
    {
        $this->pdo->prepare('DELETE FROM post_categories WHERE post_id = :id')->execute(['id' => $postId]);
        $stmt = $this->pdo->prepare('INSERT INTO post_categories (post_id, category_id) VALUES (:post_id, :category_id)');
        foreach (array_unique(array_map('intval', $categoryIds)) as $categoryId) {
            $stmt->execute(['post_id' => $postId, 'category_id' => $categoryId]);
        }
    }

    public function setTags(int $postId, array $tagIds): void
    {
        $this->pdo->prepare('DELETE FROM post_tags WHERE post_id = :id')->execute(['id' => $postId]);
        $stmt = $this->pdo->prepare('INSERT INTO post_tags (post_id, tag_id) VALUES (:post_id, :tag_id)');
        foreach (array_unique(array_map('intval', $tagIds)) as $tagId) {
            $stmt->execute(['post_id' => $postId, 'tag_id' => $tagId]);
        }
    }

    public function setRelated(int $postId, array $relatedIds): void
    {
        $this->pdo->prepare('DELETE FROM post_related WHERE post_id = :id')->execute(['id' => $postId]);
        $stmt = $this->pdo->prepare('INSERT INTO post_related (post_id, related_post_id, position) VALUES (:post_id, :related_id, :position)');
        $position = 0;
        foreach (array_unique(array_map('intval', $relatedIds)) as $relatedId) {
            if ($relatedId === $postId) {
                continue;
            }
            $stmt->execute(['post_id' => $postId, 'related_id' => $relatedId, 'position' => $position]);
            $position++;
        }
    }

    public function getRelated(int $postId, string $locale): array
    {
        $this->publishDuePosts();
        $stmt = $this->pdo->prepare(
            "SELECT p.* FROM post_related pr
             INNER JOIN posts p ON p.id = pr.related_post_id
             WHERE pr.post_id = :post_id AND p.locale = :locale AND p.status = 'published' AND p.published_at <= :now
             ORDER BY pr.position ASC"
        );
        $stmt->execute(['post_id' => $postId, 'locale' => $locale, 'now' => gmdate('Y-m-d H:i:s')]);
        return $stmt->fetchAll();
    }

    /** The translation counterpart (if any and if published), used for hreflang + language switcher. */
    public function findTranslation(string $translationGroupId, string $targetLocale, int $exceptId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM posts WHERE translation_group_id = :group AND locale = :locale AND id != :except_id'
        );
        $stmt->execute(['group' => $translationGroupId, 'locale' => $targetLocale, 'except_id' => $exceptId]);
        return $stmt->fetch() ?: null;
    }

    public function all(): array
    {
        return $this->pdo->query('SELECT id, title, slug, locale, status FROM posts ORDER BY title ASC')->fetchAll();
    }
}
