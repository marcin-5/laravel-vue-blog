<?php

namespace App\DataTransferObjects\Blogger;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class SimpleGroupData
{
    public function __construct(
        public int $id,
        public string $name,
    ) {}
}
