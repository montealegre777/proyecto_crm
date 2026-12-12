<?php
declare(strict_types=1);

abstract class Controller
{
    protected function render(string $view, array $data = [], ?string $layout = 'panel'): void
    {
        $file = dirname(__DIR__) . '/views/' . $view . '.php';
        if (!is_file($file)) {
            self::renderError(404);
            return;
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = ob_get_clean();

        if ($layout === null) {
            echo $content;
            return;
        }
        $layoutFile = dirname(__DIR__) . '/views/layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            echo $content;
            return;
        }
        require $layoutFile;
    }

    public static function redirect(string $route, array $query = []): never
    {
        $target = url($route);
        if ($query) {
            $target .= (str_contains($target, '?') ? '&' : '?') . http_build_query($query);
        }
        header('Location: ' . $target, true, 303);
        exit;
    }

    public static function renderError(int $code): void
    {
        http_response_code($code);
        $view = match ($code) {
            403 => 'compartido/403', 404 => 'compartido/404', default => 'compartido/500',
        };
        $file = dirname(__DIR__) . '/views/' . $view . '.php';
        if (is_file($file)) {
            require $file;
        } else {
            echo '<h1>' . $code . '</h1>';
        }
    }
}
