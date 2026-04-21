<?php
declare(strict_types=1);

namespace HumanAI\Core;

/**
 * PSR-4 autoloader for the HumanAI\ namespace, used when Composer's
 * vendor/autoload.php hasn't been generated yet.
 */
final class Autoloader
{
    public static function register(string $baseDir): void
    {
        spl_autoload_register(static function (string $class) use ($baseDir): void {
            $prefix = 'HumanAI\\';
            if (!str_starts_with($class, $prefix)) {
                return;
            }
            $relative = substr($class, strlen($prefix));
            $path = $baseDir . '/src/' . str_replace('\\', '/', $relative) . '.php';
            if (is_file($path)) {
                require $path;
            }
        });
    }
}
