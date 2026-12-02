<?php

namespace App\DataTransferObjects\Blogger;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class ManagedCategoryData
{
    /**
     * @param  string|array<string, string>  $name
     */
    public function __construct(
        public int $id,
        public string|array $name,
    ) {}
}
