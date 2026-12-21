<?php
declare(strict_types=1);

/**
 * CLI: restore a previously created backup.
 * Usage: php database/restore.php database/backups/backup-2026-01-01-120000.sqlite
 *        php database/restore.php database/backups/backup-2026-01-01-120000.sql   (mysql)
 */

require __DIR__ . '/../bootstrap.php';

$config = require __DIR__ . '/../config/config.php';
$backupFile = $argv[1] ?? null;

if (!$backupFile || !is_file($backupFile)) {
    fwrite(STDERR, "Usage: php database/restore.php <path-to-backup-file>\n");
    exit(1);
}

if ($config['db']['driver'] === 'sqlite') {
    $dest = $config['db']['sqlite_path'];
    if (is_file($dest)) {
        copy($dest, $dest . '.before-restore-' . gmdate('Y-m-d-His'));
    }
    copy($backupFile, $dest);
    echo "Restored SQLite database from {$backupFile}\n";
} else {
    $db = $config['db'];
    $cmd = sprintf(
        'mysql --host=%s --port=%s --user=%s --password=%s %s < %s',
        escapeshellarg($db['host']),
        escapeshellarg((string) $db['port']),
        escapeshellarg($db['user']),
        escapeshellarg($db['password']),
        escapeshellarg($db['name']),
        escapeshellarg($backupFile)
    );
    passthru($cmd, $exitCode);
    if ($exitCode !== 0) {
        fwrite(STDERR, "Restore failed (exit code {$exitCode}).\n");
        exit(1);
    }
    echo "Restored MySQL database from {$backupFile}\n";
}
