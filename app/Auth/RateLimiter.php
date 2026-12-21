<?php
declare(strict_types=1);

namespace App\Auth;

use PDO;

/** Brute-force login protection: locks an email+IP pair out after repeated failures. */
final class RateLimiter
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_MINUTES = 15;
    private const LOCKOUT_MINUTES = 15;

    public function __construct(private PDO $pdo)
    {
    }

    public function tooManyAttempts(string $email, string $ip): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) AS c FROM login_attempts
             WHERE email = :email AND ip = :ip AND success = 0
               AND created_at >= :since'
        );
        $stmt->execute([
            'email' => $email,
            'ip' => $ip,
            'since' => gmdate('Y-m-d H:i:s', time() - self::WINDOW_MINUTES * 60),
        ]);
        $count = (int) $stmt->fetch()['c'];
        return $count >= self::MAX_ATTEMPTS;
    }

    public function recordAttempt(string $email, string $ip, bool $success): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO login_attempts (email, ip, success, created_at) VALUES (:email, :ip, :success, :created_at)'
        );
        $stmt->execute([
            'email' => $email,
            'ip' => $ip,
            'success' => $success ? 1 : 0,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    public function lockoutMinutesRemaining(string $email, string $ip): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT created_at FROM login_attempts
             WHERE email = :email AND ip = :ip AND success = 0
             ORDER BY created_at DESC LIMIT 1'
        );
        $stmt->execute(['email' => $email, 'ip' => $ip]);
        $row = $stmt->fetch();
        if (!$row) {
            return 0;
        }
        $lastAttempt = strtotime($row['created_at'] . ' UTC');
        $unlockAt = $lastAttempt + self::LOCKOUT_MINUTES * 60;
        $remaining = (int) ceil(($unlockAt - time()) / 60);
        return max(0, $remaining);
    }
}
