<?php

declare(strict_types=1);

namespace CareerLog\Helpers;

final class View
{
    /**
     * Render a view template wrapped in views/layouts/main.php.
     */
    public static function render(string $template, array $data = []): void
    {
        $templateFile = VIEW_PATH . '/' . ltrim($template, '/') . '.php';
        if (!is_file($templateFile)) {
            http_response_code(500);
            echo 'View not found: ' . e($template);
            return;
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $templateFile;
        $content = (string) ob_get_clean();

        require VIEW_PATH . '/layouts/main.php';
    }
}
