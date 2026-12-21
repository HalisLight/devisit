<?php
declare(strict_types=1);

namespace App\Support;

/** Small collection of validation helpers used by admin controllers before writing to the DB. */
final class Validator
{
    public static function required(?string $value): bool
    {
        return $value !== null && trim($value) !== '';
    }

    public static function maxLength(?string $value, int $max): bool
    {
        return $value === null || mb_strlen($value, 'UTF-8') <= $max;
    }

    public static function inList(?string $value, array $allowed): bool
    {
        return $value !== null && in_array($value, $allowed, true);
    }

    public static function email(?string $value): bool
    {
        return $value !== null && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function isValidSlug(?string $value): bool
    {
        return $value !== null && preg_match('/^[\p{L}\p{N}]+(-[\p{L}\p{N}]+)*$/u', $value) === 1;
    }

    public static function isValidDate(?string $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        return \DateTime::createFromFormat('Y-m-d\TH:i', $value) !== false
            || \DateTime::createFromFormat('Y-m-d H:i:s', $value) !== false;
    }

    /** Rejects path traversal / absolute paths in a user-supplied relative path fragment. */
    public static function isSafeRelativePath(string $path): bool
    {
        if ($path === '' || str_contains($path, "\0")) {
            return false;
        }
        if (str_contains($path, '..')) {
            return false;
        }
        return !str_starts_with($path, '/') && !preg_match('/^[a-zA-Z]:/', $path);
    }
}
