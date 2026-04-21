<?php
declare(strict_types=1);

namespace HumanAI\Support\Citations;

final class CitationResult
{
    public function __construct(
        public string $title,
        public ?string $doi,
        public string $authors,
        public ?int    $year,
        public ?string $venue,
        public string  $source, // crossref|openalex|semantic_scholar
        public array   $raw = []
    ) {}

    public function toRow(): array
    {
        return [
            'doi'        => $this->doi,
            'title'      => $this->title,
            'authors'    => $this->authors,
            'year'       => $this->year,
            'venue'      => $this->venue,
            'source_api' => $this->source,
            'raw_json'   => json_encode($this->raw, JSON_UNESCAPED_UNICODE),
        ];
    }

    /** APA-ish inline citation */
    public function inline(): string
    {
        $firstAuthor = explode(',', $this->authors)[0] ?? 'Author';
        $year = $this->year ?? 'n.d.';
        return "({$firstAuthor}, {$year})";
    }
}
