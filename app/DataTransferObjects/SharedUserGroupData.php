<?php

namespace App\DataTransferObjects;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class SharedUserGroupData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
    ) {}
}
