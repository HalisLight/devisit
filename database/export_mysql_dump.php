<?php
declare(strict_types=1);

/**
 * Generates a complete, ready-to-import MySQL/MariaDB dump (schema + all
 * current data) from the local SQLite database — for deploying to hosts
 * where you only have phpMyAdmin/a "restore from .sql" tool and no SSH to
 * run install.php / migrate_static_content.php directly against MySQL.
 *
 * Usage: php database/export_mysql_dump.php > database/hostinger_export.sql
 */

require __DIR__ . '/../bootstrap.php';

$sqliteConfig = require __DIR__ . '/../config/config.php';
$sqlitePath = $sqliteConfig['db']['sqlite_path'];
if (!is_file($sqlitePath)) {
    fwrite(STDERR, "No local SQLite database found at {$sqlitePath}. Run install.php + migrate_static_content.php first.\n");
    exit(1);
}
$pdo = new PDO('sqlite:' . $sqlitePath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// --- 1. Schema: same translation install.php applies for the mysql driver ---
$schemaSql = file_get_contents(__DIR__ . '/schema.sql');
$schemaSql = preg_replace('/INTEGER PRIMARY KEY AUTOINCREMENT/i', 'INT AUTO_INCREMENT PRIMARY KEY', $schemaSql);
$schemaSql = preg_replace('/CREATE INDEX IF NOT EXISTS\s+(\S+)\s+ON/i', 'CREATE INDEX $1 ON', $schemaSql);

// Strip full-line "--" comments (same fix as install.php) then split into statements.
$statements = array_filter(array_map('trim', preg_split('/;\s*(?:\n|$)/', $schemaSql)));
$createStatements = [];
foreach ($statements as $statement) {
    $lines = array_filter(
        explode("\n", $statement),
        static fn (string $line): bool => !str_starts_with(trim($line), '--')
    );
    $statement = trim(implode("\n", $lines));
    if ($statement === '') {
        continue;
    }
    // Give every table utf8mb4 + InnoDB explicitly (SQLite has no such clause to translate from).
    if (preg_match('/^CREATE TABLE/i', $statement)) {
        $statement .= ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    }
    $createStatements[] = $statement;
}

// --- 2. Data: dump every row of every real table (skip SQLite-internal ones) ---
$skipTables = ['sqlite_sequence'];
$tables = array_diff(
    $pdo->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN),
    $skipTables
);

// Insert in FK-safe order: independent tables first, dependents after.
$order = [
    'users', 'media', 'settings', 'redirects', 'categories', 'tags',
    'pages', 'posts', 'post_categories', 'post_tags', 'post_related',
    'content_blocks', 'reusable_blocks', 'seo_meta', 'media_usage', 'login_attempts',
];
$orderedTables = array_values(array_unique(array_merge($order, $tables)));
$orderedTables = array_intersect($orderedTables, $tables);

function mysqlQuote(PDO $pdo, mixed $value): string
{
    if ($value === null) {
        return 'NULL';
    }
    if (is_int($value) || is_float($value)) {
        return (string) $value;
    }
    return $pdo->quote((string) $value);
}

echo "-- DeVisIT CMS — full MySQL export generated " . gmdate('c') . "\n";
echo "-- Import this file via phpMyAdmin (or Hostinger's backup-upload tool) into an empty MySQL/MariaDB database.\n\n";
echo "SET FOREIGN_KEY_CHECKS=0;\n\n";

foreach ($createStatements as $statement) {
    echo $statement . ";\n\n";
}

foreach ($orderedTables as $table) {
    $rows = $pdo->query("SELECT * FROM {$table}")->fetchAll();
    if (!$rows) {
        continue;
    }
    $columns = array_keys($rows[0]);
    $columnList = implode(', ', $columns);
    $rowCount = count($rows);
    echo "-- Data for {$table} ({$rowCount} rows)\n";
    foreach ($rows as $row) {
        $values = implode(', ', array_map(static fn ($v) => mysqlQuote($pdo, $v), $row));
        echo "INSERT INTO {$table} ({$columnList}) VALUES ({$values});\n";
    }
    echo "\n";
}

echo "SET FOREIGN_KEY_CHECKS=1;\n";
