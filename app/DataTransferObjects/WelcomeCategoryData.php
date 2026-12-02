<?php

namespace App\DataTransferObjects;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class WelcomeCategoryData
{
    public function __construct(
        public int $id,
        public string $slug,
        public string $name,
    ) {}
}
