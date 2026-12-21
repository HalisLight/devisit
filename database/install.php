<?php
declare(strict_types=1);

/**
 * CLI installer: creates the database schema for the configured driver.
 * Usage:  php database/install.php
 *
 * Safe to re-run — statements that fail because the object already exists
 * are reported but do not stop the install.
 */

require __DIR__ . '/../bootstrap.php';

use App\Core\Database;

$config = require __DIR__ . '/../config/config.php';
$pdo = Database::connect($config);

$sql = file_get_contents(__DIR__ . '/schema.sql');
if ($sql === false) {
    fwrite(STDERR, "Could not read schema.sql\n");
    exit(1);
}

if ($config['db']['driver'] === 'mysql') {
    // Translate SQLite-flavoured DDL tokens to MySQL/MariaDB equivalents.
    $sql = preg_replace('/INTEGER PRIMARY KEY AUTOINCREMENT/i', 'INT AUTO_INCREMENT PRIMARY KEY', $sql);
    $sql = preg_replace('/CREATE INDEX IF NOT EXISTS\s+(\S+)\s+ON/i', 'CREATE INDEX $1 ON', $sql);
}

$statements = array_filter(array_map('trim', preg_split('/;\s*(?:\n|$)/', $sql)));

$created = 0;
$skipped = 0;

foreach ($statements as $statement) {
    // Strip full-line "--" comments from within the statement (not just a leading
    // check) — a comment block sitting directly above a CREATE TABLE with no blank
    // line between them is still one statement once split on ";".
    $lines = array_filter(
        explode("\n", $statement),
        static fn (string $line): bool => !str_starts_with(trim($line), '--')
    );
    $statement = trim(implode("\n", $lines));

    if ($statement === '') {
        continue;
    }
    try {
        $pdo->exec($statement);
        $created++;
    } catch (\PDOException $e) {
        // Idempotent re-run: ignore "already exists" style errors, surface anything else.
        if (stripos($e->getMessage(), 'already exists') !== false || stripos($e->getMessage(), 'Duplicate') !== false) {
            $skipped++;
            continue;
        }
        fwrite(STDERR, "Failed statement:\n{$statement}\n\n{$e->getMessage()}\n");
        exit(1);
    }
}

echo "Schema install complete. {$created} statements applied, {$skipped} skipped (already existed).\n";
echo 'Driver: ' . $config['db']['driver'] . "\n";
if ($config['db']['driver'] === 'sqlite') {
    echo 'SQLite file: ' . $config['db']['sqlite_path'] . "\n";
}
