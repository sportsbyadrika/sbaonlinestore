<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    /** Renders a page inside a layout ("shop", "admin", or null for none). */
    public static function show(string $template, array $data = [], ?string $layout = 'shop', int $status = 200): void
    {
        http_response_code($status);
        $content = self::partial($template, $data);
        // Validation errors and old input are for one page view only.
        unset($_SESSION['old'], $_SESSION['errors']);
        echo $layout === null ? $content : self::partial("layouts/$layout", ['content' => $content] + $data);
    }

    public static function partial(string $template, array $data = []): string
    {
        $__file = BASE_PATH . "/app/Views/$template.php";
        unset($template);
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $__file;
            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
