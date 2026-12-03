<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class View
{
    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $view, array $data = [], string $layout = 'layouts/app'): void
    {
        $viewFile = BASE_PATH . '/app/Views/' . str_replace('.', '/', $view) . '.php';
        $layoutFile = BASE_PATH . '/app/Views/' . str_replace('.', '/', $layout) . '.php';

        if (!is_file($viewFile)) {
            throw new RuntimeException('No existe la vista: ' . $view);
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        if ($layout === '') {
            echo $content;
            return;
        }

        if (!is_file($layoutFile)) {
            throw new RuntimeException('No existe el layout: ' . $layout);
        }

        require $layoutFile;
    }
}
