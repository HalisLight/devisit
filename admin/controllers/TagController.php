<?php
declare(strict_types=1);

namespace Admin\Controllers;

use App\Auth\Auth;
use App\Auth\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Tag;
use PDO;

final class TagController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function index(): void
    {
        $auth = new Auth($this->pdo);
        $model = new Tag($this->pdo);
        View::renderAdmin('tags/index', [
            'pageTitle' => 'Tags',
            'activeNav' => 'tags',
            'currentUser' => $auth->user(),
            'tagsEn' => $model->all('de'),
            'flash' => $_SESSION['_flash'] ?? null,
        ]);
        unset($_SESSION['_flash']);
    }

    public function delete(int $id): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }
        (new Tag($this->pdo))->delete($id);
        $_SESSION['_flash'] = 'Tag deleted.';
        Response::redirect('/admin/tags');
    }
}
