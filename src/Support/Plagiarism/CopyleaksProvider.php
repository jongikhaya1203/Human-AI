<?php
declare(strict_types=1);

namespace HumanAI\Support\Plagiarism;

use HumanAI\Core\App;
use HumanAI\Support\Http;

/**
 * Copyleaks adapter (REST API). Requires an email + API key from your Copyleaks account.
 * This implementation authenticates and submits a scan; polling/result retrieval happens
 * via a webhook (Copyleaks requires a public webhook URL). For local/dev use the
 * submission returns a job id and the report can be viewed from the Copyleaks dashboard.
 *
 * Docs: https://api.copyleaks.com/documentation
 */
final class CopyleaksProvider implements PlagiarismProvider
{
    public function name(): string { return 'copyleaks'; }

    public function submit(string $title, string $text): array
    {
        $email = (string) App::config('plagiarism.copyleaks_email', '');
        $key   = (string) App::config('plagiarism.copyleaks_api_key', '');
        if ($email === '' || $key === '') {
            throw new \RuntimeException('Copyleaks credentials missing (COPYLEAKS_EMAIL, COPYLEAKS_API_KEY).');
        }

        $auth = Http::postJson('https://id.copyleaks.com/v3/account/login/api', [
            'email' => $email,
            'key'   => $key,
        ], [], 30);
        if ($auth['status'] >= 300 || !isset($auth['json']['access_token'])) {
            throw new \RuntimeException('Copyleaks auth failed: HTTP ' . $auth['status']);
        }
        $token = $auth['json']['access_token'];
        $scanId = bin2hex(random_bytes(8));

        $res = Http::postJson(
            "https://api.copyleaks.com/v3/scans/submit/file/{$scanId}",
            [
                'base64'     => base64_encode($text),
                'filename'   => substr(preg_replace('/[^a-zA-Z0-9_.-]/', '_', $title) ?? 'doc', 0, 80) . '.txt',
                'properties' => [
                    'webhooks' => [
                        // Copyleaks requires HTTPS webhooks. For local dev leave these empty
                        // and poll via their dashboard/exports.
                        'status' => '',
                    ],
                    'sandbox' => true,
                ],
            ],
            ['Authorization' => 'Bearer ' . $token],
            60
        );

        return [
            'external_id'      => $scanId,
            'status'           => $res['status'] < 300 ? 'submitted' : 'failed',
            'similarity_score' => null,
            'report_url'       => null,
            'raw'              => $res['json'] ?? ['body' => $res['body']],
        ];
    }
}
