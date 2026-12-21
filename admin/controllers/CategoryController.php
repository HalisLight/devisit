<?php
declare(strict_types=1);

namespace Admin\Controllers;

use App\Auth\Auth;
use App\Auth\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Category;
use App\Support\Slug;
use App\Support\Validator;
use PDO;

final class CategoryController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function index(): void
    {
        $auth = new Auth($this->pdo);
        $model = new Category($this->pdo);
        View::renderAdmin('categories/index', [
            'pageTitle' => 'Categories',
            'activeNav' => 'categories',
            'currentUser' => $auth->user(),
            'categoriesEn' => $model->all('de'),
            'flash' => $_SESSION['_flash'] ?? null,
        ]);
        unset($_SESSION['_flash']);
    }

    public function create(): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }
        $name = Request::input('name', '');
        $locale = in_array(Request::input('locale', 'de'), ['de', 'ar'], true) ? Request::input('locale', 'de') : 'de';

        if (!Validator::required($name)) {
            $_SESSION['_flash'] = 'Category name is required.';
            Response::redirect('/admin/categories');
        }

        $model = new Category($this->pdo);
        $slug = Slug::make($name, $locale);
        $slug = Slug::unique($slug, fn ($s) => $model->slugExists($s, $locale));
        $model->create($name, $slug, Request::input('description'), $locale, null);

        $_SESSION['_flash'] = 'Category created.';
        Response::redirect('/admin/categories');
    }

    public function delete(int $id): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }
        (new Category($this->pdo))->delete($id);
        $_SESSION['_flash'] = 'Category deleted.';
        Response::redirect('/admin/categories');
    }
}
