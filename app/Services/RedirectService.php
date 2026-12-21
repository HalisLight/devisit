<?php
declare(strict_types=1);

namespace App\Services;

use PDO;

final class RedirectService
{
    public static function resolve(PDO $pdo, string $path): ?array
    {
        $normalized = '/' . trim($path, '/');
        $stmt = $pdo->prepare('SELECT * FROM redirects WHERE from_path = :path');
        $stmt->execute(['path' => $normalized]);
        return $stmt->fetch() ?: null;
    }
}
