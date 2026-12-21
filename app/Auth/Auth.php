<?php
declare(strict_types=1);

namespace App\Auth;

use App\Core\Request;
use App\Core\Response;
use PDO;

final class Auth
{
    private const SESSION_USER_ID = '_auth_user_id';
    private const SESSION_LOCK_IP = '_auth_bound_ip';

    public function __construct(private PDO $pdo)
    {
    }

    public function attempt(string $email, string $password, string $ip): bool
    {
        $limiter = new RateLimiter($this->pdo);
        if ($limiter->tooManyAttempts($email, $ip)) {
            return false;
        }

        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $limiter->recordAttempt($email, $ip, false);
            return false;
        }

        $limiter->recordAttempt($email, $ip, true);
        $this->login((int) $user['id']);

        // Rehash transparently if the algorithm/cost has been upgraded since this hash was created.
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $update = $this->pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
            $update->execute(['hash' => $newHash, 'id' => $user['id']]);
        }

        return true;
    }

    private function login(int $userId): void
    {
        // Regenerate the session ID on privilege change to prevent session fixation.
        session_regenerate_id(true);
        $_SESSION[self::SESSION_USER_ID] = $userId;
        $_SESSION[self::SESSION_LOCK_IP] = Request::ip();

        $stmt = $this->pdo->prepare('UPDATE users SET last_login_at = :now WHERE id = :id');
        $stmt->execute(['now' => gmdate('Y-m-d H:i:s'), 'id' => $userId]);
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    public function check(): bool
    {
        return !empty($_SESSION[self::SESSION_USER_ID]);
    }

    public function id(): ?int
    {
        return $_SESSION[self::SESSION_USER_ID] ?? null;
    }

    public function user(): ?array
    {
        if (!$this->check()) {
            return null;
        }
        $stmt = $this->pdo->prepare('SELECT id, name, email, role FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $this->id()]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function requireLogin(): void
    {
        if (!$this->check()) {
            Response::redirect('/admin/login');
        }
    }
}
