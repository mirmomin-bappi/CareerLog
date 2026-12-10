<?php

declare(strict_types=1);

/**
 * CareerLog Application Bootstrap & Configuration
 * Pure Core PHP .env loader, autoloader, timezone, and session setup.
 */

define('BASE_PATH', dirname(__DIR__));
define('VIEW_PATH', BASE_PATH . '/views');

/**
 * Load key=value pairs from .env (falls back safely to .env.example defaults if missing).
 */
function loadEnv(string $path): void
{
    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $pos));
        $val = trim(substr($trimmed, $pos + 1));
        $val = trim($val, "\"'");

        if ($key !== '' && getenv($key) === false) {
            putenv("{$key}={$val}");
            $_ENV[$key] = $val;
        }
    }
}

loadEnv(BASE_PATH . '/.env');

function env(string $key, ?string $default = null): ?string
{
    $value = $_ENV[$key] ?? getenv($key);
    if ($value === false || $value === null) {
        return $default;
    }
    return (string) $value;
}

date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Tokyo') ?? 'Asia/Tokyo');

$isDebug = strtolower(env('APP_DEBUG', 'true') ?? 'true') === 'true';
error_reporting($isDebug ? E_ALL : E_ALL & ~E_DEPRECATED & ~E_NOTICE);
ini_set('display_errors', $isDebug ? '1' : '0');

// Lightweight PSR-4 Autoloader for CareerLog\ -> src/
spl_autoload_register(static function (string $class): void {
    $prefix = 'CareerLog\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = BASE_PATH . '/src/' . $relative . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

// Start HTTP session only in web SAPI (not CLI scripts)
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

require_once BASE_PATH . '/config/database.php';

/**
 * Global HTML output escaper (XSS defense).
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Build an internal query-string URL cleanly.
 */
function url(string $page, array $params = []): string
{
    $query = array_merge(['page' => $page], array_filter(
        $params,
        static fn ($v): bool => $v !== null && $v !== ''
    ));
    return '?' . http_build_query($query);
}

/**
 * Perform an HTTP redirect and terminate execution.
 */
function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}
