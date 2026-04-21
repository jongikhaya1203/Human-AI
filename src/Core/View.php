<?php
declare(strict_types=1);

namespace HumanAI\Core;

final class View
{
    public static function render(string $view, array $data = []): string
    {
        $file = App::basePath('views/' . str_replace('.', '/', $view) . '.php');
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: {$view}");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        include $file;
        return (string) ob_get_clean();
    }

    public static function layout(string $view, array $data = [], string $layout = 'layouts/app'): string
    {
        $content = self::render($view, $data);
        $data['content'] = $content;
        $data['flash'] = Flash::pull();
        $data['authUser'] = Auth::user();
        return self::render($layout, $data);
    }

    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
