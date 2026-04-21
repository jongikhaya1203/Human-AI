<?php
declare(strict_types=1);

namespace HumanAI\Support\Citations;

use HumanAI\Core\App;
use HumanAI\Support\Http;

final class OpenAlex
{
    /** @return CitationResult[] */
    public static function search(string $query, int $limit = 10): array
    {
        $mailto = (string) App::config('citations.openalex_mailto', '');
        $url = 'https://api.openalex.org/works?'
             . http_build_query([
                 'search'   => $query,
                 'per-page' => $limit,
                 'mailto'   => $mailto ?: null,
             ]);

        $data = Http::getJson($url, [], 20);
        $items = $data['results'] ?? [];
        $out = [];
        foreach ($items as $it) {
            $authors = [];
            foreach (($it['authorships'] ?? []) as $a) {
                $name = $a['author']['display_name'] ?? '';
                if ($name !== '') {
                    $authors[] = $name;
                }
            }
            $out[] = new CitationResult(
                title:   (string) ($it['title'] ?? ''),
                doi:     isset($it['doi']) ? ltrim(str_replace('https://doi.org/', '', (string) $it['doi']), '/') : null,
                authors: implode('; ', $authors),
                year:    isset($it['publication_year']) ? (int) $it['publication_year'] : null,
                venue:   $it['host_venue']['display_name'] ?? ($it['primary_location']['source']['display_name'] ?? null),
                source:  'openalex',
                raw:     $it,
            );
        }
        return $out;
    }
}
