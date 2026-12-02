<?php

namespace App\DataTransferObjects\Stats;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class StatsOptionData
{
    public function __construct(
        public int $id,
        public string $name,
    ) {}
}
