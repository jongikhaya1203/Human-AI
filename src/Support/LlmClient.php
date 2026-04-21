<?php
declare(strict_types=1);

namespace HumanAI\Support;

use HumanAI\Core\App;

/**
 * Minimal LLM client supporting OpenAI and Anthropic Messages APIs.
 * Configure via .env: LLM_PROVIDER=openai|anthropic, LLM_MODEL, OPENAI_API_KEY / ANTHROPIC_API_KEY.
 */
final class LlmClient
{
    /** Whether an API key is present for the currently configured provider. */
    public static function isConfigured(): bool
    {
        $provider = App::config('llm.provider', 'openai');
        $key = $provider === 'anthropic'
            ? (string) App::config('llm.anthropic_key', '')
            : (string) App::config('llm.openai_key', '');
        return $key !== '';
    }

    /** Which provider is configured (e.g. "openai", "anthropic"). */
    public static function provider(): string
    {
        return (string) App::config('llm.provider', 'openai');
    }

    public static function complete(string $system, string $user, array $opts = []): string
    {
        $provider = App::config('llm.provider', 'openai');
        $model    = $opts['model'] ?? App::config('llm.model', 'gpt-4o-mini');
        $temp     = (float) ($opts['temperature'] ?? 0.7);

        if ($provider === 'anthropic') {
            return self::anthropic($system, $user, (string) $model, $temp);
        }
        return self::openai($system, $user, (string) $model, $temp);
    }

    private static function openai(string $system, string $user, string $model, float $temp): string
    {
        $key = (string) App::config('llm.openai_key');
        if ($key === '') {
            throw new \RuntimeException('OPENAI_API_KEY is not set in .env');
        }
        $base = rtrim((string) App::config('llm.openai_base_url', 'https://api.openai.com/v1'), '/');
        $headers = ['Authorization' => 'Bearer ' . $key];
        // OpenRouter asks integrators to identify themselves (optional but recommended).
        if (str_contains($base, 'openrouter.ai')) {
            $headers['HTTP-Referer'] = (string) App::config('app.url', 'http://localhost');
            $headers['X-Title']      = (string) App::config('app.name', 'Human AI');
        }
        $res = Http::postJson($base . '/chat/completions', [
            'model'       => $model,
            'temperature' => $temp,
            'messages'    => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user',   'content' => $user],
            ],
        ], $headers, 120);

        if ($res['status'] >= 300 || !$res['json']) {
            throw new \RuntimeException('OpenAI error: HTTP ' . $res['status'] . ' ' . substr($res['body'], 0, 500));
        }
        $text = $res['json']['choices'][0]['message']['content'] ?? '';
        return (string) $text;
    }

    private static function anthropic(string $system, string $user, string $model, float $temp): string
    {
        $key = (string) App::config('llm.anthropic_key');
        if ($key === '') {
            throw new \RuntimeException('ANTHROPIC_API_KEY is not set in .env');
        }
        $res = Http::postJson('https://api.anthropic.com/v1/messages', [
            'model'       => $model,
            'max_tokens'  => 4096,
            'temperature' => $temp,
            'system'      => $system,
            'messages'    => [
                ['role' => 'user', 'content' => $user],
            ],
        ], [
            'x-api-key'         => $key,
            'anthropic-version' => '2023-06-01',
        ], 120);

        if ($res['status'] >= 300 || !$res['json']) {
            throw new \RuntimeException('Anthropic error: HTTP ' . $res['status'] . ' ' . substr($res['body'], 0, 500));
        }
        $parts = $res['json']['content'] ?? [];
        $text = '';
        foreach ($parts as $p) {
            if (($p['type'] ?? '') === 'text') {
                $text .= $p['text'];
            }
        }
        return $text;
    }
}
