<?php
declare(strict_types=1);

namespace HumanAI\Support;

/**
 * Tiny HTTP client built on cURL so the app runs without Guzzle too.
 * Returns ['status'=>int, 'body'=>string, 'json'=>array|null].
 */
final class Http
{
    public static function request(
        string $method,
        string $url,
        array $headers = [],
        ?string $body = null,
        int $timeout = 60
    ): array {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('cURL extension is required.');
        }
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER     => self::flattenHeaders($headers),
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $resp = curl_exec($ch);
        if ($resp === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new \RuntimeException("HTTP error: {$err}");
        }
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $json = json_decode((string) $resp, true);
        return ['status' => $status, 'body' => (string) $resp, 'json' => is_array($json) ? $json : null];
    }

    public static function getJson(string $url, array $headers = [], int $timeout = 30): array
    {
        $headers['Accept'] = $headers['Accept'] ?? 'application/json';
        $res = self::request('GET', $url, $headers, null, $timeout);
        return $res['json'] ?? [];
    }

    public static function postJson(string $url, array $data, array $headers = [], int $timeout = 60): array
    {
        $headers['Content-Type'] = 'application/json';
        $headers['Accept']       = $headers['Accept'] ?? 'application/json';
        $body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return self::request('POST', $url, $headers, $body ?: '{}', $timeout);
    }

    private static function flattenHeaders(array $h): array
    {
        $out = [];
        foreach ($h as $k => $v) {
            $out[] = is_int($k) ? (string) $v : "$k: $v";
        }
        return $out;
    }
}
