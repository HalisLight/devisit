<?php
declare(strict_types=1);

namespace Admin\Controllers;

use App\Auth\Auth;
use App\Auth\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\SeoMeta;
use App\Services\SeoInput;
use App\Support\Slug;
use App\Support\Validator;
use PDO;

final class PageController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function index(): void
    {
        $auth = new Auth($this->pdo);
        View::renderAdmin('pages/index', [
            'pageTitle' => 'Pages',
            'activeNav' => 'pages',
            'currentUser' => $auth->user(),
            'pages' => (new Page($this->pdo))->all(),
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
        $page = (new Page($this->pdo))->find($id);
        if (!$page) {
            Response::notFound();
        }
        $this->renderForm($page);
    }

    private function renderForm(?array $page): void
    {
        $auth = new Auth($this->pdo);
        View::renderAdmin('pages/form', [
            'pageTitle' => $page ? 'Edit page' : 'New page',
            'activeNav' => 'pages',
            'currentUser' => $auth->user(),
            'pdo' => $this->pdo,
            'page' => $page,
            'locale' => $page['locale'] ?? (Request::query('locale') ?: 'de'),
            'seo' => $page ? (new SeoMeta($this->pdo))->find('page', (int) $page['id']) : null,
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
        $page = (new Page($this->pdo))->find($id);
        if (!$page) {
            Response::notFound();
        }
        $this->save($page);
    }

    private function save(?array $existing): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }

        $pageModel = new Page($this->pdo);
        $title = Request::input('title', '');
        $locale = in_array(Request::input('locale', 'de'), ['de', 'ar'], true) ? Request::input('locale') : 'de';

        if (!Validator::required($title)) {
            $_SESSION['_form_error'] = 'Title is required.';
            Response::redirect($existing ? "/admin/pages/{$existing['id']}/edit" : '/admin/pages/new');
        }

        // System pages (the original 8) keep their fixed slug; only custom pages allow a chosen slug.
        if ($existing && (int) $existing['is_system'] === 1) {
            $slug = $existing['slug'];
        } else {
            $slugInput = Request::input('slug', '');
            $slug = Validator::required($slugInput) ? Slug::make($slugInput, $locale) : Slug::make($title, $locale);
            $slug = Slug::unique($slug, fn ($s) => $pageModel->slugExists($s, $locale, $existing['id'] ?? null));
        }

        $status = in_array(Request::input('status', 'draft'), ['draft', 'published'], true) ? Request::input('status') : 'draft';
        $publishedAtInput = Request::input('published_at', '');
        $publishedAt = $publishedAtInput !== '' ? self::toDbDate($publishedAtInput) : ($existing['published_at'] ?? null);
        if ($status === 'published' && $publishedAt === null) {
            $publishedAt = gmdate('Y-m-d H:i:s');
        }

        $translationGroupId = $existing['translation_group_id'] ?? null;
        $linkTranslationId = (int) Request::input('link_translation_id', '0');
        if ($linkTranslationId > 0) {
            $target = $pageModel->find($linkTranslationId);
            if ($target) {
                $translationGroupId = $target['translation_group_id'] ?: bin2hex(random_bytes(8));
            }
        }

        $data = [
            'slug' => $slug,
            'title' => $title,
            'template' => 'default',
            'status' => $status,
            'locale' => $locale,
            'translation_group_id' => $translationGroupId,
            'is_system' => $existing['is_system'] ?? 0,
            'published_at' => $publishedAt,
        ];

        if ($existing) {
            $pageModel->update((int) $existing['id'], $data);
            $pageId = (int) $existing['id'];
        } else {
            $pageId = $pageModel->create($data);
        }

        if ($linkTranslationId > 0 && $translationGroupId) {
            $target = $pageModel->find($linkTranslationId);
            if ($target && !$target['translation_group_id']) {
                $pageModel->update($linkTranslationId, array_merge($target, ['translation_group_id' => $translationGroupId]));
            }
        }

        $seoInput = SeoInput::parse(Request::inputArray('seo'));
        if ($seoInput['error']) {
            $_SESSION['_form_error'] = $seoInput['error'];
        } else {
            (new SeoMeta($this->pdo))->save('page', $pageId, $seoInput['data']);
            if ($seoInput['redirectFrom']) {
                (new Redirect($this->pdo))->create($seoInput['redirectFrom'], \App\Core\Url::page($slug, $locale), 301);
            }
        }

        $_SESSION['_flash'] = 'Page saved.';
        Response::redirect("/admin/pages/{$pageId}/edit");
    }

    public function delete(int $id): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }
        $deleted = (new Page($this->pdo))->delete($id);
        $_SESSION['_flash'] = $deleted ? 'Page deleted.' : 'This is a core site page and cannot be deleted (you can unpublish it instead).';
        Response::redirect('/admin/pages');
    }

    private static function toDbDate(string $input): ?string
    {
        $dt = \DateTime::createFromFormat('Y-m-d\TH:i', $input) ?: \DateTime::createFromFormat('Y-m-d H:i:s', $input);
        return $dt ? $dt->format('Y-m-d H:i:s') : null;
    }
}
