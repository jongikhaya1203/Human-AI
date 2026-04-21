<?php
declare(strict_types=1);

namespace HumanAI\Modules\Humanize;

final class DehumanizeController extends HumanizeController
{
    public function __construct()
    {
        parent::__construct('dehumanize');
    }
}
