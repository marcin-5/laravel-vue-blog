<?php

namespace App\DataTransferObjects\Dashboard;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class PostPerformanceData
{
    public function __construct(
        public int $id,
        public string $title,
        public float $ratio,
    ) {}
}
