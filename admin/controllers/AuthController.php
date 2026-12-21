<?php
declare(strict_types=1);

namespace Admin\Controllers;

use App\Auth\Auth;
use App\Auth\Csrf;
use App\Auth\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use PDO;

final class AuthController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function showLogin(): void
    {
        $auth = new Auth($this->pdo);
        if ($auth->check()) {
            Response::redirect('/admin');
        }
        View::renderAdmin('login', ['error' => null]);
    }

    public function login(): void
    {
        if (!Csrf::verify(Request::input('csrf_token'))) {
            View::renderAdmin('login', ['error' => 'Your session expired. Please try again.']);
            return;
        }

        $email = Request::input('email', '');
        $password = Request::input('password', '');
        $ip = Request::ip();

        $limiter = new RateLimiter($this->pdo);
        if ($limiter->tooManyAttempts($email, $ip)) {
            $minutes = $limiter->lockoutMinutesRemaining($email, $ip);
            View::renderAdmin('login', ['error' => "Too many failed attempts. Try again in {$minutes} minute(s)."]);
            return;
        }

        $auth = new Auth($this->pdo);
        if ($auth->attempt($email, $password, $ip)) {
            Csrf::rotate();
            Response::redirect('/admin');
        }

        View::renderAdmin('login', ['error' => 'Incorrect email or password.']);
    }

    public function logout(): void
    {
        if (Csrf::verify(Request::input('csrf_token'))) {
            (new Auth($this->pdo))->logout();
        }
        Response::redirect('/admin/login');
    }
}
