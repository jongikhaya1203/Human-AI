<?php
declare(strict_types=1);

namespace HumanAI\Support\Plagiarism;

use HumanAI\Core\App;
use HumanAI\Support\Http;

/**
 * Turnitin Core API (TCA) adapter — institution-only.
 *
 * TCA requires a signed integration agreement with Turnitin; the endpoint
 * and API key are issued per-institution. This adapter implements the
 * documented flow (create submission → upload file → request similarity report)
 * but will fail cleanly if credentials aren't present.
 *
 * Docs: https://developers.turnitin.com/docs/tca
 */
final class TurnitinProvider implements PlagiarismProvider
{
    public function name(): string { return 'turnitin_tca'; }

    public function submit(string $title, string $text): array
    {
        $base = rtrim((string) App::config('plagiarism.turnitin_base_url', ''), '/');
        $key  = (string) App::config('plagiarism.turnitin_api_key', '');
        $name = (string) App::config('plagiarism.turnitin_name', '');

        if ($base === '' || $key === '' || $name === '') {
            throw new \RuntimeException(
                'Turnitin TCA is institution-only. Set TURNITIN_TCA_BASE_URL, TURNITIN_TCA_API_KEY, '
                . 'TURNITIN_TCA_INTEGRATION_NAME in .env once you have institutional access.'
            );
        }

        $headers = [
            'Authorization'        => 'Bearer ' . $key,
            'X-Turnitin-Integration-Name'    => $name,
            'X-Turnitin-Integration-Version' => '1.0',
        ];

        // 1) Create submission
        $create = Http::postJson($base . '/submissions', [
            'title'   => $title,
            'owner'   => 'humanai-user',
            'metadata'=> ['source' => 'humanai'],
        ], $headers, 30);
        if ($create['status'] >= 300 || empty($create['json']['id'])) {
            throw new \RuntimeException('Turnitin create submission failed: HTTP ' . $create['status']);
        }
        $subId = $create['json']['id'];

        // 2) Upload raw text (TCA accepts text/plain uploads for a submission id)
        Http::request('PUT', $base . '/submissions/' . urlencode($subId) . '/original',
            array_merge($headers, [
                'Content-Type'        => 'text/plain',
                'Content-Disposition' => 'inline; filename="submission.txt"',
            ]),
            $text,
            120
        );

        // 3) Request similarity report
        Http::request('PUT', $base . '/submissions/' . urlencode($subId) . '/similarity',
            array_merge($headers, ['Content-Type' => 'application/json']),
            json_encode(['generation_settings' => ['search_repositories' => ['INTERNET','PUBLICATION']]]) ?: '{}',
            30
        );

        return [
            'external_id'      => (string) $subId,
            'status'           => 'processing',
            'similarity_score' => null,
            'report_url'       => null,
            'raw'              => $create['json'] ?? [],
        ];
    }
}
