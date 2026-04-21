<?php
declare(strict_types=1);

namespace HumanAI\Core;

/**
 * Static app holder: config + bootstrap.
 */
final class App
{
    private static array $config = [];
    private static string $basePath = '';

    public static function boot(string $basePath): void
    {
        self::$basePath = rtrim($basePath, '/\\');
        Env::load(self::$basePath . '/.env');
        self::$config = require self::$basePath . '/config/config.php';

        $debug = self::$config['app']['debug'] ?? false;
        ini_set('display_errors', $debug ? '1' : '0');
        error_reporting($debug ? E_ALL : (E_ALL & ~E_DEPRECATED & ~E_NOTICE));

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_name('humanai');
            session_start();
        }
    }

    public static function basePath(string $suffix = ''): string
    {
        return self::$basePath . ($suffix !== '' ? '/' . ltrim($suffix, '/') : '');
    }

    /**
     * @return mixed
     */
    public static function config(?string $key = null, $default = null)
    {
        if ($key === null) {
            return self::$config;
        }
        $parts = explode('.', $key);
        $v = self::$config;
        foreach ($parts as $p) {
            if (!is_array($v) || !array_key_exists($p, $v)) {
                return $default;
            }
            $v = $v[$p];
        }
        return $v;
    }

    public static function url(string $path = ''): string
    {
        $base = self::$config['app']['url'] ?? '';
        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }
}
