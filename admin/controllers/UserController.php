<?php
declare(strict_types=1);

namespace Admin\Controllers;

use App\Auth\Auth;
use App\Auth\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\User;
use App\Support\Validator;
use PDO;

final class UserController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function index(): void
    {
        $auth = new Auth($this->pdo);
        View::renderAdmin('users/index', [
            'pageTitle' => 'Administrators',
            'activeNav' => 'users',
            'currentUser' => $auth->user(),
            'users' => (new User($this->pdo))->all(),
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
        $email = Request::input('email', '');
        $password = Request::input('password', '');
        $userModel = new User($this->pdo);

        if (!Validator::required($name) || !Validator::email($email) || strlen($password) < 10) {
            $_SESSION['_flash'] = 'Name, a valid email, and a password of at least 10 characters are required.';
            Response::redirect('/admin/users');
        }
        if ($userModel->emailExists($email)) {
            $_SESSION['_flash'] = 'An administrator with that email already exists.';
            Response::redirect('/admin/users');
        }

        $userModel->create($name, $email, $password, 'admin');
        $_SESSION['_flash'] = 'Administrator created.';
        Response::redirect('/admin/users');
    }

    public function changePassword(): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }
        $auth = new Auth($this->pdo);
        $userModel = new User($this->pdo);
        $currentPassword = Request::input('current_password', '');
        $newPassword = Request::input('new_password', '');
        $confirmPassword = Request::input('confirm_password', '');

        $me = $userModel->findWithHash((int) $auth->id());
        if (!$me || !password_verify($currentPassword, $me['password_hash'])) {
            $_SESSION['_flash'] = 'Current password is incorrect.';
            Response::redirect('/admin/users');
        }
        if (strlen($newPassword) < 10) {
            $_SESSION['_flash'] = 'New password must be at least 10 characters.';
            Response::redirect('/admin/users');
        }
        if ($newPassword !== $confirmPassword) {
            $_SESSION['_flash'] = 'New password and confirmation do not match.';
            Response::redirect('/admin/users');
        }

        $userModel->updatePassword((int) $auth->id(), $newPassword);
        $_SESSION['_flash'] = 'Your password has been updated.';
        Response::redirect('/admin/users');
    }

    public function delete(int $id): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            Response::forbidden();
        }
        $auth = new Auth($this->pdo);
        $userModel = new User($this->pdo);

        if ($auth->id() === $id) {
            $_SESSION['_flash'] = 'You cannot delete your own account while logged in as it.';
            Response::redirect('/admin/users');
        }
        if ($userModel->count() <= 1) {
            $_SESSION['_flash'] = 'At least one administrator account must remain.';
            Response::redirect('/admin/users');
        }

        $userModel->delete($id);
        $_SESSION['_flash'] = 'Administrator removed.';
        Response::redirect('/admin/users');
    }
}
