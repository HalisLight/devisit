<?php
declare(strict_types=1);

/**
 * CLI: create (or reset the password of) an administrator account.
 * Usage: php database/create_admin.php "Name" "email@example.com" "PlainPassword"
 */

require __DIR__ . '/../bootstrap.php';

use App\Core\Database;

[, $name, $email, $password] = $argv + [null, null, null, null];

if (!$name || !$email || !$password) {
    fwrite(STDERR, "Usage: php database/create_admin.php \"Name\" \"email@example.com\" \"PlainPassword\"\n");
    exit(1);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Invalid email address.\n");
    exit(1);
}

if (strlen($password) < 10) {
    fwrite(STDERR, "Password must be at least 10 characters.\n");
    exit(1);
}

$config = require __DIR__ . '/../config/config.php';
$pdo = Database::connect($config);

$hash = password_hash($password, PASSWORD_DEFAULT);

$existing = $pdo->prepare('SELECT id FROM users WHERE email = :email');
$existing->execute(['email' => $email]);
$row = $existing->fetch();

if ($row) {
    $stmt = $pdo->prepare('UPDATE users SET name = :name, password_hash = :hash, failed_attempts = 0, locked_until = NULL WHERE id = :id');
    $stmt->execute(['name' => $name, 'hash' => $hash, 'id' => $row['id']]);
    echo "Existing user updated (password reset): {$email}\n";
} else {
    $stmt = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, role, created_at) VALUES (:name, :email, :hash, :role, :created_at)'
    );
    $stmt->execute([
        'name' => $name,
        'email' => $email,
        'hash' => $hash,
        'role' => 'admin',
        'created_at' => gmdate('Y-m-d H:i:s'),
    ]);
    echo "Administrator created: {$email}\n";
}
