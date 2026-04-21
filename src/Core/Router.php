<?php
declare(strict_types=1);

namespace HumanAI\Core;

final class Router
{
    /** @var array<string, array<int, array{path:string, handler:callable|array, middleware:array}>> */
    private array $routes = [
        'GET' => [], 'POST' => [], 'PUT' => [], 'PATCH' => [], 'DELETE' => [],
    ];

    public function get(string $path, $handler, array $middleware = []): void    { $this->add('GET',    $path, $handler, $middleware); }
    public function post(string $path, $handler, array $middleware = []): void   { $this->add('POST',   $path, $handler, $middleware); }
    public function put(string $path, $handler, array $middleware = []): void    { $this->add('PUT',    $path, $handler, $middleware); }
    public function patch(string $path, $handler, array $middleware = []): void  { $this->add('PATCH',  $path, $handler, $middleware); }
    public function delete(string $path, $handler, array $middleware = []): void { $this->add('DELETE', $path, $handler, $middleware); }

    private function add(string $method, string $path, $handler, array $middleware): void
    {
        $this->routes[$method][] = ['path' => $path, 'handler' => $handler, 'middleware' => $middleware];
    }

    public function dispatch(string $method, string $path): void
    {
        foreach ($this->routes[$method] ?? [] as $route) {
            $params = [];
            if ($this->match($route['path'], $path, $params)) {
                Csrf::check();
                foreach ($route['middleware'] as $mw) {
                    if (is_callable($mw)) {
                        $mw();
                    }
                }
                $this->invoke($route['handler'], $params);
                return;
            }
        }
        Response::abort(404, "Route not found: {$method} {$path}");
    }

    private function match(string $pattern, string $path, array &$params): bool
    {
        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';
        if (preg_match($regex, $path, $m)) {
            foreach ($m as $k => $v) {
                if (!is_int($k)) {
                    $params[$k] = $v;
                }
            }
            return true;
        }
        return false;
    }

    private function invoke($handler, array $params): void
    {
        if (is_callable($handler)) {
            echo $handler(...array_values($params));
            return;
        }
        [$class, $action] = $handler;
        $controller = new $class();
        echo $controller->$action(...array_values($params));
    }
}
