<?php
declare(strict_types=1);

namespace HumanAI\Support\Plagiarism;

interface PlagiarismProvider
{
    /**
     * Submit text for plagiarism analysis.
     * @return array{external_id:?string, status:string, similarity_score:?float, report_url:?string, raw:array}
     */
    public function submit(string $title, string $text): array;

    public function name(): string;
}
