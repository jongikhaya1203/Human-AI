<?php
declare(strict_types=1);

/**
 * Audit: extract every route from src/routes.php, verify the controller class/method
 * exists, and (for GETs with no params) live-hit the URL and report HTTP status.
 *
 * Usage: php bin/audit_routes.php
 */

use HumanAI\Core\App;
use HumanAI\Core\Autoloader;

if (PHP_SAPI !== 'cli') { fwrite(STDERR, "CLI only\n"); exit(1); }

$base = dirname(__DIR__);
if (is_file($base . '/vendor/autoload.php')) {
    require $base . '/vendor/autoload.php';
} else {
    require $base . '/src/Core/Autoloader.php';
    Autoloader::register($base);
}
App::boot($base);

$routesSrc = (string) file_get_contents($base . '/src/routes.php');

// Parse lines like: $router->get('/path', [Class::class, 'method'], ...)
$pattern = '/\$router->(get|post|put|patch|delete)\s*\(\s*\'([^\']+)\'\s*,\s*\[([A-Za-z_\\\\]+)::class\s*,\s*\'([A-Za-z_]+)\'\s*\]/';
preg_match_all($pattern, $routesSrc, $m, PREG_SET_ORDER);

$report = [];
$missing = 0;
foreach ($m as $row) {
    [$_, $method, $path, $class, $action] = $row;
    $method = strtoupper($method);
    $fqcn = strpos($class, '\\') === 0 ? substr($class, 1) : $class;
    $resolved = resolveClass($routesSrc, $fqcn);
    $exists = class_exists($resolved) && method_exists($resolved, $action);
    if (!$exists) $missing++;
    $report[] = [
        'method' => $method,
        'path'   => $path,
        'class'  => $resolved,
        'action' => $action,
        'wired'  => $exists ? 'OK' : 'MISSING',
    ];
}

echo "=== Route → controller audit ===\n";
echo sprintf("%-6s %-55s %-10s %-50s\n", 'METHOD', 'PATH', 'STATUS', 'HANDLER');
foreach ($report as $r) {
    echo sprintf("%-6s %-55s %-10s %s::%s\n", $r['method'], $r['path'], $r['wired'], $r['class'], $r['action']);
}
echo "\n{$missing} missing handler(s).\n";

echo "\n=== Live GET probe (no-param routes only) ===\n";
$baseUrl = 'http://localhost/humanAI/public';
// Log in first
$cookieJar = sys_get_temp_dir() . '/audit_cookies.txt';
@unlink($cookieJar);
$loginForm = httpGet("$baseUrl/login", $cookieJar);
if (preg_match('/name="_csrf"\s+value="([^"]+)"/', $loginForm['body'], $tm)) {
    $token = $tm[1];
    httpPost("$baseUrl/login", [
        '_csrf' => $token,
        'email' => 'admin@example.com',
        'password' => 'changeme123',
    ], $cookieJar);
}

foreach ($report as $r) {
    if ($r['method'] !== 'GET') continue;
    if (str_contains($r['path'], '{')) continue; // skip parameterised for now
    $url = $baseUrl . $r['path'];
    $res = httpGet($url, $cookieJar);
    echo sprintf("GET  %-55s HTTP %d (%d bytes)\n", $r['path'], $res['status'], strlen($res['body']));
}

echo "\nDone.\n";

/** resolve short class name (from `use`) into fqcn */
function resolveClass(string $src, string $name): string {
    if (strpos($name, '\\') !== false) return $name;
    if (preg_match('/^use\s+([A-Za-z_\\\\]+\\\\' . preg_quote($name, '/') . ')(?:\s+as\s+[A-Za-z_]+)?\s*;/m', $src, $m)) {
        return $m[1];
    }
    // aliased: use Foo\Bar as Baz;
    if (preg_match('/^use\s+([A-Za-z_\\\\]+)\s+as\s+' . preg_quote($name, '/') . '\s*;/m', $src, $m)) {
        return $m[1];
    }
    return $name;
}

function httpGet(string $url, string $cookieJar): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR      => $cookieJar,
        CURLOPT_COOKIEFILE     => $cookieJar,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $body = (string) curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['status' => $status, 'body' => $body];
}

function httpPost(string $url, array $data, string $cookieJar): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR      => $cookieJar,
        CURLOPT_COOKIEFILE     => $cookieJar,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($data),
        CURLOPT_TIMEOUT        => 10,
    ]);
    $body = (string) curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['status' => $status, 'body' => $body];
}
