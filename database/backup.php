<?php
declare(strict_types=1);

/**
 * CLI: back up the database.
 *   - sqlite: copies the .sqlite file (safe: SQLite files are single-file, and
 *     PHP's copy() takes a consistent snapshot as long as nothing is mid-write).
 *   - mysql: shells out to mysqldump. Requires the mysqldump binary on PATH.
 *
 * Usage: php database/backup.php
 * Output: database/backups/backup-YYYY-mm-dd-HHiiss.(sqlite|sql)
 */

require __DIR__ . '/../bootstrap.php';

$config = require __DIR__ . '/../config/config.php';
$backupDir = __DIR__ . '/backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0775, true);
}

$stamp = gmdate('Y-m-d-His');

if ($config['db']['driver'] === 'sqlite') {
    $source = $config['db']['sqlite_path'];
    if (!is_file($source)) {
        fwrite(STDERR, "No SQLite database found at {$source}\n");
        exit(1);
    }
    $dest = $backupDir . "/backup-{$stamp}.sqlite";
    copy($source, $dest);
    echo "Backup written to {$dest}\n";
} else {
    $db = $config['db'];
    $dest = $backupDir . "/backup-{$stamp}.sql";
    $cmd = sprintf(
        'mysqldump --host=%s --port=%s --user=%s --password=%s %s > %s',
        escapeshellarg($db['host']),
        escapeshellarg((string) $db['port']),
        escapeshellarg($db['user']),
        escapeshellarg($db['password']),
        escapeshellarg($db['name']),
        escapeshellarg($dest)
    );
    passthru($cmd, $exitCode);
    if ($exitCode !== 0) {
        fwrite(STDERR, "mysqldump failed (exit code {$exitCode}). Is mysqldump installed and on PATH?\n");
        exit(1);
    }
    echo "Backup written to {$dest}\n";
}
