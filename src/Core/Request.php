<?php
declare(strict_types=1);

namespace HumanAI\Core;

final class Request
{
    public static function method(): string
    {
        $m = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($m === 'POST' && isset($_POST['_method'])) {
            $override = strtoupper((string) $_POST['_method']);
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                return $override;
            }
        }
        return $m;
    }

    public static function path(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $uri = parse_url($uri, PHP_URL_PATH) ?: '/';

        // Strip the subfolder prefix so routes can be registered as "/admin" etc.
        // Apache on Windows may differ in case between SCRIPT_NAME and REQUEST_URI
        // (e.g. "/HumanAI/public/..." vs "/humanAI/public/..."), so match case-insensitively.
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        $prefix = rtrim(str_replace('\\', '/', dirname($script)), '/');
        if ($prefix !== '' && stripos($uri, $prefix) === 0) {
            $uri = substr($uri, strlen($prefix));
        }
        if ($uri === '' || $uri === false) {
            $uri = '/';
        }
        return $uri;
    }

    public static function input(string $key, $default = null)
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    public static function all(): array
    {
        return array_merge($_GET, $_POST);
    }

    public static function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    }

    public static function file(string $key): ?array
    {
        return $_FILES[$key] ?? null;
    }
}
