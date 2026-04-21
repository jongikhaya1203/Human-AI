<?php
declare(strict_types=1);

namespace HumanAI\Core;

final class Response
{
    public static function redirect(string $url, int $status = 302): void
    {
        header('Location: ' . $url, true, $status);
        exit;
    }

    public static function redirectBack(string $fallback = '/'): void
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? null;
        self::redirect($ref ?: $fallback);
    }

    public static function json($data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function abort(int $status, string $message = ''): void
    {
        http_response_code($status);
        $view = $status === 404 ? 'errors/404' : ($status === 403 ? 'errors/403' : 'errors/500');
        echo View::render($view, ['message' => $message, 'status' => $status]);
        exit;
    }
}
