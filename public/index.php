<?php
declare(strict_types=1);

use HumanAI\Core\App;
use HumanAI\Core\Autoloader;
use HumanAI\Core\Request;
use HumanAI\Core\Response;
use HumanAI\Core\Router;

$base = dirname(__DIR__);

// Prefer Composer's autoloader if present; otherwise fall back to the bundled PSR-4 autoloader.
if (is_file($base . '/vendor/autoload.php')) {
    require $base . '/vendor/autoload.php';
} else {
    require $base . '/src/Core/Autoloader.php';
    Autoloader::register($base);
}

App::boot($base);

$router = new Router();
require $base . '/src/routes.php';

try {
    $router->dispatch(Request::method(), Request::path());
} catch (\Throwable $e) {
    if (App::config('app.debug')) {
        http_response_code(500);
        echo '<pre style="padding:1rem;background:#1e1e1e;color:#eee;">'
           . htmlspecialchars((string) $e, ENT_QUOTES)
           . '</pre>';
        exit;
    }
    Response::abort(500, 'Internal server error.');
}
