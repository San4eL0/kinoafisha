<?php
/**
 * Базовый шаблонизатор.
 */

class View
{
    public static function render(string $template, array $data = [], string $layout = 'main'): void
    {
        extract($data, EXTR_SKIP);

        ob_start();
        $templateFile = dirname(__DIR__, 2) . '/views/' . $template . '.php';
        if (!is_file($templateFile)) {
            ob_end_clean();
            throw new RuntimeException("View template not found: $template");
        }
        require $templateFile;
        $content = ob_get_clean();

        $layoutFile = dirname(__DIR__, 2) . '/views/layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            throw new RuntimeException("Layout not found: $layout");
        }
        require $layoutFile;
    }

    public static function partial(string $name, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        $file = dirname(__DIR__, 2) . '/views/partials/' . $name . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
}
