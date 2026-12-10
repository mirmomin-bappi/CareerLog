<?php

declare(strict_types=1);

namespace CareerLog\Helpers;

/**
 * Input normalization helpers: converts empty HTML form strings ("")
 * into NULL so optional MySQL CHECK constraints behave cleanly.
 */
final class Input
{
    public static function string(array $source, string $key, string $default = ''): string
    {
        return trim((string) ($source[$key] ?? $default));
    }

    public static function nullableString(array $source, string $key): ?string
    {
        $val = trim((string) ($source[$key] ?? ''));
        return $val === '' ? null : $val;
    }

    public static function nullableInt(array $source, string $key): ?int
    {
        $val = trim((string) ($source[$key] ?? ''));
        if ($val === '' || !is_numeric($val)) {
            return null;
        }
        return (int) $val;
    }

    public static function nullableFloat(array $source, string $key): ?float
    {
        $val = trim((string) ($source[$key] ?? ''));
        if ($val === '' || !is_numeric($val)) {
            return null;
        }
        return (float) $val;
    }

    public static function bool(array $source, string $key): int
    {
        return !empty($source[$key]) ? 1 : 0;
    }

    public static function positiveInt(array $source, string $key, int $default = 0): int
    {
        $val = filter_var($source[$key] ?? null, FILTER_VALIDATE_INT);
        return ($val !== false && $val > 0) ? $val : $default;
    }

    public static function enum(array $source, string $key, array $allowed, string $default): string
    {
        $val = trim((string) ($source[$key] ?? ''));
        return in_array($val, $allowed, true) ? $val : $default;
    }
}
