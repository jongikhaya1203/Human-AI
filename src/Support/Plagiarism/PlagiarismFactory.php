<?php
declare(strict_types=1);

namespace HumanAI\Support\Plagiarism;

use HumanAI\Core\App;

final class PlagiarismFactory
{
    public static function make(?string $provider = null): PlagiarismProvider
    {
        $provider = $provider ?? (string) App::config('plagiarism.provider', 'copyleaks');
        return match ($provider) {
            'turnitin', 'turnitin_tca' => new TurnitinProvider(),
            default                    => new CopyleaksProvider(),
        };
    }
}
