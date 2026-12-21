<?php
declare(strict_types=1);

namespace Admin\Controllers;

use App\Auth\Auth;
use App\Auth\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Redirect;
use App\Support\Validator;
use PDO;

final class RedirectController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function index(): void
    {
        $auth = new Auth($this->pdo);
        View::renderAdmin('redirects/index', [
            'pageTitle' => 'Redirects',
            'activeNav' => 'redirects',
            'currentUser' => $auth->user(),
            'redirects' => (new Redirect($this->pdo))->all(),
            'flash' => $_SESSION['_flash'] ?? null,
        ]);
        unset($_SESSION['_flash']);
    }

    public function create(): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }
        $from = Request::input('from_path', '');
        $to = Request::input('to_path', '');
        $status = (int) Request::input('status_code', '301');
        $status = in_array($status, [301, 302], true) ? $status : 301;

        if (!Validator::required($from) || !Validator::required($to)) {
            $_SESSION['_flash'] = 'Both the old and new paths are required.';
            Response::redirect('/admin/redirects');
        }

        $from = '/' . ltrim(trim($from), '/');
        (new Redirect($this->pdo))->create($from, trim($to), $status);
        $_SESSION['_flash'] = 'Redirect created.';
        Response::redirect('/admin/redirects');
    }

    public function delete(int $id): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }
        (new Redirect($this->pdo))->delete($id);
        $_SESSION['_flash'] = 'Redirect removed.';
        Response::redirect('/admin/redirects');
    }
}
