<?php
declare(strict_types=1);

namespace HumanAI\Support\Citations;

use HumanAI\Core\App;
use HumanAI\Support\Http;

final class SemanticScholar
{
    /** @return CitationResult[] */
    public static function search(string $query, int $limit = 10): array
    {
        $url = 'https://api.semanticscholar.org/graph/v1/paper/search?'
             . http_build_query([
                 'query'  => $query,
                 'limit'  => $limit,
                 'fields' => 'title,authors.name,year,venue,externalIds',
             ]);
        $headers = [];
        $key = (string) App::config('citations.semantic_scholar_key', '');
        if ($key !== '') {
            $headers['x-api-key'] = $key;
        }
        $data = Http::getJson($url, $headers, 20);
        $items = $data['data'] ?? [];
        $out = [];
        foreach ($items as $it) {
            $authors = [];
            foreach (($it['authors'] ?? []) as $a) {
                if (!empty($a['name'])) {
                    $authors[] = $a['name'];
                }
            }
            $out[] = new CitationResult(
                title:   (string) ($it['title'] ?? ''),
                doi:     $it['externalIds']['DOI'] ?? null,
                authors: implode('; ', $authors),
                year:    isset($it['year']) ? (int) $it['year'] : null,
                venue:   $it['venue'] ?? null,
                source:  'semantic_scholar',
                raw:     $it,
            );
        }
        return $out;
    }
}
