<?php
declare(strict_types=1);

namespace HumanAI\Support\Citations;

use HumanAI\Core\App;
use HumanAI\Support\Http;

final class CrossRef
{
    /** @return CitationResult[] */
    public static function search(string $query, int $limit = 10): array
    {
        $mailto = (string) App::config('citations.crossref_mailto', '');
        $url = 'https://api.crossref.org/works?'
             . http_build_query([
                 'query' => $query,
                 'rows'  => $limit,
                 'select'=> 'DOI,title,author,issued,container-title',
                 'mailto'=> $mailto ?: null,
             ]);

        $data = Http::getJson($url, [], 20);
        $items = $data['message']['items'] ?? [];
        $out = [];
        foreach ($items as $it) {
            $authors = [];
            foreach (($it['author'] ?? []) as $a) {
                $name = trim(($a['family'] ?? '') . (isset($a['given']) ? ', ' . $a['given'] : ''));
                if ($name !== '') {
                    $authors[] = $name;
                }
            }
            $year = $it['issued']['date-parts'][0][0] ?? null;
            $out[] = new CitationResult(
                title:   (string) ($it['title'][0] ?? ''),
                doi:     $it['DOI'] ?? null,
                authors: implode('; ', $authors),
                year:    $year ? (int) $year : null,
                venue:   $it['container-title'][0] ?? null,
                source:  'crossref',
                raw:     $it,
            );
        }
        return $out;
    }
}
