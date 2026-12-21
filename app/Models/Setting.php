<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

/** Global reusable settings: nav, footer, contact, social, CTA, company info, logo/favicon, analytics. */
final class Setting
{
    public function __construct(private PDO $pdo)
    {
    }

    public function get(string $key, string $locale = 'all', mixed $default = null): mixed
    {
        $stmt = $this->pdo->prepare('SELECT value FROM settings WHERE setting_key = :key AND locale = :locale');
        $stmt->execute(['key' => $key, 'locale' => $locale]);
        $row = $stmt->fetch();
        if (!$row) {
            return $default;
        }
        $decoded = json_decode($row['value'], true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : $row['value'];
    }

    public function set(string $key, mixed $value, string $locale = 'all'): void
    {
        $encoded = is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $existing = $this->pdo->prepare('SELECT 1 FROM settings WHERE setting_key = :key AND locale = :locale');
        $existing->execute(['key' => $key, 'locale' => $locale]);

        if ($existing->fetch()) {
            $stmt = $this->pdo->prepare('UPDATE settings SET value = :value WHERE setting_key = :key AND locale = :locale');
        } else {
            $stmt = $this->pdo->prepare('INSERT INTO settings (setting_key, locale, value) VALUES (:key, :locale, :value)');
        }
        $stmt->execute(['key' => $key, 'locale' => $locale, 'value' => $encoded]);
    }

    /** All settings for a given locale, merged with the shared ('all') scope. */
    public function allForLocale(string $locale): array
    {
        $stmt = $this->pdo->prepare('SELECT setting_key, locale, value FROM settings WHERE locale = :locale OR locale = :all');
        $stmt->execute(['locale' => $locale, 'all' => 'all']);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $decoded = json_decode($row['value'], true);
            $out[$row['setting_key']] = json_last_error() === JSON_ERROR_NONE ? $decoded : $row['value'];
        }
        return $out;
    }
}
