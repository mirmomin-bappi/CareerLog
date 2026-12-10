<?php

declare(strict_types=1);

/**
 * Strict PHP PDO Connection Factory for CareerLog (MySQL 8.4 / InnoDB).
 * Enforces native prepared statements (ATTR_EMULATE_PREPARES => false)
 * and exception-based error handling.
 */
final class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $host    = env('DB_HOST', '127.0.0.1');
        $port    = env('DB_PORT', '3306');
        $dbName  = env('DB_DATABASE', 'careerlog_db');
        $user    = env('DB_USERNAME', 'root');
        $pass    = env('DB_PASSWORD', '');
        $charset = env('DB_CHARSET', 'utf8mb4');

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $host,
            $port,
            $dbName,
            $charset
        );

        self::$instance = new PDO($dsn, (string) $user, (string) $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$charset} COLLATE {$charset}_unicode_ci",
        ]);

        return self::$instance;
    }

    public static function resetConnection(): void
    {
        self::$instance = null;
    }
}
