<?php

declare(strict_types=1);

namespace CareerLog\Helpers;

final class Csrf
{
    private const SESSION_KEY = '_careerlog_csrf_token';

    public static function token(): string
    {
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION[self::SESSION_KEY];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . e(self::token()) . '">';
    }

    public static function verify(?string $submittedToken): bool
    {
        $expected = $_SESSION[self::SESSION_KEY] ?? '';
        if (!is_string($submittedToken) || $expected === '') {
            return false;
        }
        return hash_equals($expected, $submittedToken);
    }
}
