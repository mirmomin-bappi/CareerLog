<?php

declare(strict_types=1);

namespace CareerLog\Helpers;

final class Flash
{
    private const SESSION_KEY = '_careerlog_flash';
    private const OLD_KEY     = '_careerlog_old_input';

    public static function set(string $type, string $message): void
    {
        $_SESSION[self::SESSION_KEY][] = [
            'type'    => $type,
            'message' => $message,
        ];
    }

    /**
     * Retrieve and clear all queued flash messages.
     * @return array<int, array{type: string, message: string}>
     */
    public static function consume(): array
    {
        $messages = $_SESSION[self::SESSION_KEY] ?? [];
        unset($_SESSION[self::SESSION_KEY]);
        return is_array($messages) ? $messages : [];
    }

    /**
     * Store submitted form values temporarily across a validation redirect.
     */
    public static function setOld(array $input): void
    {
        unset($input['_csrf_token']);
        $_SESSION[self::OLD_KEY] = $input;
    }

    /**
     * Retrieve and clear previously flashed form input.
     */
    public static function consumeOld(): array
    {
        $old = $_SESSION[self::OLD_KEY] ?? [];
        unset($_SESSION[self::OLD_KEY]);
        return is_array($old) ? $old : [];
    }
}
