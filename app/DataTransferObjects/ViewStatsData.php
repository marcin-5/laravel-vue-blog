<?php

namespace App\DataTransferObjects;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class ViewStatsData
{
    public function __construct(
        public int $anonymous,
        public int $bots,
        public int $consented,
        public int $markdown,
    ) {}
}
