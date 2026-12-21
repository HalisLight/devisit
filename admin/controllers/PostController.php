<?php
declare(strict_types=1);

namespace Admin\Controllers;

use App\Auth\Auth;
use App\Auth\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\SeoMeta;
use App\Models\Tag;
use App\Models\User;
use App\Services\SeoInput;
use App\Support\Slug;
use App\Support\Validator;
use PDO;

final class PostController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function index(): void
    {
        $auth = new Auth($this->pdo);
        $postModel = new Post($this->pdo);

        $filters = [
            'locale' => Request::query('locale') ?: null,
            'status' => Request::query('status') ?: null,
            'search' => Request::query('q') ?: null,
        ];
        $page = max(1, (int) (Request::query('page', '1')));
        $perPage = 20;
        $result = $postModel->listForAdmin($filters, $perPage, ($page - 1) * $perPage);

        View::renderAdmin('posts/index', [
            'pageTitle' => 'Blog posts',
            'activeNav' => 'posts',
            'currentUser' => $auth->user(),
            'posts' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'perPage' => $perPage,
            'filters' => $filters,
            'flash' => $_SESSION['_flash'] ?? null,
        ]);
        unset($_SESSION['_flash']);
    }

    public function create(): void
    {
        $this->renderForm(null);
    }

    public function edit(int $id): void
    {
        $post = (new Post($this->pdo))->find($id);
        if (!$post) {
            Response::notFound();
        }
        $this->renderForm($post);
    }

    private function renderForm(?array $post): void
    {
        $auth = new Auth($this->pdo);
        $locale = $post['locale'] ?? (Request::query('locale') ?: 'de');
        $pdo = $this->pdo;

        $postModel = new Post($pdo);
        $categoryModel = new Category($pdo);
        $tagModel = new Tag($pdo);
        $userModel = new User($pdo);
        $mediaModel = new Media($pdo);

        $featuredImage = !empty($post['featured_image_id']) ? $mediaModel->find((int) $post['featured_image_id']) : null;
        $selectedCategoryIds = $post ? array_column($categoryModel->forPost((int) $post['id']), 'id') : [];
        $selectedTagNames = $post ? implode(', ', array_column($tagModel->forPost((int) $post['id']), 'name')) : '';
        $selectedRelatedIds = [];
        if ($post) {
            $stmt = $pdo->prepare('SELECT related_post_id FROM post_related WHERE post_id = :id ORDER BY position ASC');
            $stmt->execute(['id' => $post['id']]);
            $selectedRelatedIds = array_column($stmt->fetchAll(), 'related_post_id');
        }

        $otherLocale = $locale === 'ar' ? 'de' : 'ar';
        $translationCandidates = array_filter($postModel->all(), fn ($p) => $p['locale'] === $otherLocale && (!$post || (int) $p['id'] !== (int) $post['id']));
        $linkedTranslationId = null;
        if ($post && $post['translation_group_id']) {
            $translation = $postModel->findTranslation((string) $post['translation_group_id'], $otherLocale, (int) $post['id']);
            $linkedTranslationId = $translation['id'] ?? null;
        }

        $relatedCandidates = array_filter($postModel->all(), fn ($p) => $p['locale'] === $locale && (!$post || (int) $p['id'] !== (int) $post['id']));

        View::renderAdmin('posts/form', [
            'pageTitle' => $post ? 'Edit post' : 'New post',
            'activeNav' => 'posts',
            'currentUser' => $auth->user(),
            'pdo' => $pdo,
            'post' => $post,
            'locale' => $locale,
            'featuredImage' => $featuredImage,
            'categories' => $categoryModel->all($locale),
            'selectedCategoryIds' => $selectedCategoryIds,
            'selectedTagNames' => $selectedTagNames,
            'users' => $userModel->all(),
            'translationCandidates' => $translationCandidates,
            'linkedTranslationId' => $linkedTranslationId,
            'relatedCandidates' => $relatedCandidates,
            'selectedRelatedIds' => $selectedRelatedIds,
            'seo' => $post ? (new SeoMeta($pdo))->find('post', (int) $post['id']) : null,
            'error' => $_SESSION['_form_error'] ?? null,
        ]);
        unset($_SESSION['_form_error']);
    }

    public function store(): void
    {
        $this->save(null);
    }

    public function update(int $id): void
    {
        $post = (new Post($this->pdo))->find($id);
        if (!$post) {
            Response::notFound();
        }
        $this->save($post);
    }

    private function save(?array $existing): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }

        $postModel = new Post($this->pdo);
        $title = Request::input('title', '');
        $locale = in_array(Request::input('locale', 'de'), ['de', 'ar'], true) ? Request::input('locale') : 'de';

        if (!Validator::required($title)) {
            $_SESSION['_form_error'] = 'Title is required.';
            Response::redirect($existing ? "/admin/posts/{$existing['id']}/edit" : '/admin/posts/new');
        }

        $slugInput = Request::input('slug', '');
        $slug = Validator::required($slugInput) ? Slug::make($slugInput, $locale) : Slug::make($title, $locale);
        $exceptId = $existing['id'] ?? null;
        $slug = Slug::unique($slug, fn ($s) => $postModel->slugExists($s, $locale, $exceptId));

        $status = Request::input('status', 'draft');
        if (!in_array($status, ['draft', 'scheduled', 'published', 'unpublished'], true)) {
            $status = 'draft';
        }

        $publishedAtInput = Request::input('published_at', '');
        $scheduledAtInput = Request::input('scheduled_at', '');
        $publishedAt = Validator::isValidDate($publishedAtInput) && $publishedAtInput !== '' ? self::toDbDate($publishedAtInput) : null;
        $scheduledAt = Validator::isValidDate($scheduledAtInput) && $scheduledAtInput !== '' ? self::toDbDate($scheduledAtInput) : null;

        if ($status === 'published' && $publishedAt === null) {
            $publishedAt = gmdate('Y-m-d H:i:s');
        }
        if ($status === 'scheduled' && $scheduledAt === null) {
            $_SESSION['_form_error'] = 'A scheduled post needs a scheduled date/time.';
            Response::redirect($existing ? "/admin/posts/{$existing['id']}/edit" : '/admin/posts/new');
        }

        // Translation linking: reuse the target's group id, or mint a new shared one.
        $translationGroupId = $existing['translation_group_id'] ?? null;
        $linkTranslationId = (int) Request::input('link_translation_id', '0');
        if ($linkTranslationId > 0) {
            $target = $postModel->find($linkTranslationId);
            if ($target) {
                $translationGroupId = $target['translation_group_id'] ?: bin2hex(random_bytes(8));
            }
        } elseif ($translationGroupId === null) {
            $translationGroupId = null; // stays unlinked until explicitly connected
        }

        $data = [
            'slug' => $slug,
            'title' => $title,
            'excerpt' => Request::input('excerpt', ''),
            'author_id' => Request::input('author_id') ? (int) Request::input('author_id') : null,
            'author_name_override' => Request::input('author_name_override', '') ?: null,
            'featured_image_id' => Request::input('featured_image_id') ? (int) Request::input('featured_image_id') : null,
            'status' => $status,
            'published_at' => $publishedAt,
            'scheduled_at' => $scheduledAt,
            'locale' => $locale,
            'translation_group_id' => $translationGroupId,
        ];

        if ($existing) {
            $postModel->update((int) $existing['id'], $data);
            $postId = (int) $existing['id'];
        } else {
            $postId = $postModel->create($data);
        }

        // If we minted/joined a translation group and the target had none, backfill it too.
        if ($linkTranslationId > 0 && $translationGroupId) {
            $target = $postModel->find($linkTranslationId);
            if ($target && !$target['translation_group_id']) {
                $postModel->update($linkTranslationId, array_merge($target, ['translation_group_id' => $translationGroupId]));
            }
        }

        // Featured image usage tracking
        $mediaModel = new Media($this->pdo);
        $mediaModel->clearUsageFor('post', $postId);
        if (!empty($data['featured_image_id'])) {
            $mediaModel->markUsage((int) $data['featured_image_id'], 'post', $postId, 'featured_image');
        }

        // Categories
        $categoryIds = array_map('intval', Request::inputArray('category_ids'));
        $postModel->setCategories($postId, $categoryIds);

        // Tags (comma-separated names -> find-or-create)
        $tagModel = new Tag($this->pdo);
        $tagNames = array_filter(array_map('trim', explode(',', Request::input('tags', ''))));
        $tagIds = array_map(fn ($name) => $tagModel->findOrCreate($name, $locale), $tagNames);
        $postModel->setTags($postId, $tagIds);

        // Related posts
        $relatedIds = array_map('intval', Request::inputArray('related_ids'));
        $postModel->setRelated($postId, $relatedIds);

        // SEO
        $seoInput = SeoInput::parse(Request::inputArray('seo'));
        if ($seoInput['error']) {
            $_SESSION['_form_error'] = $seoInput['error'];
        } else {
            (new SeoMeta($this->pdo))->save('post', $postId, $seoInput['data']);
            if (!empty($seoInput['data']['og_image_id'])) {
                $mediaModel->markUsage((int) $seoInput['data']['og_image_id'], 'post', $postId, 'og_image');
            }
            if (!empty($seoInput['data']['twitter_image_id'])) {
                $mediaModel->markUsage((int) $seoInput['data']['twitter_image_id'], 'post', $postId, 'twitter_image');
            }
            if ($seoInput['redirectFrom']) {
                (new Redirect($this->pdo))->create($seoInput['redirectFrom'], \App\Core\Url::post($slug, $locale), 301);
            }
        }

        $_SESSION['_flash'] = 'Post saved.';
        Response::redirect("/admin/posts/{$postId}/edit");
    }

    public function delete(int $id): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }
        (new Media($this->pdo))->clearUsageFor('post', $id);
        (new Post($this->pdo))->delete($id);
        $_SESSION['_flash'] = 'Post deleted.';
        Response::redirect('/admin/posts');
    }

    private static function toDbDate(string $input): ?string
    {
        $dt = \DateTime::createFromFormat('Y-m-d\TH:i', $input) ?: \DateTime::createFromFormat('Y-m-d H:i:s', $input);
        return $dt ? $dt->format('Y-m-d H:i:s') : null;
    }
}
