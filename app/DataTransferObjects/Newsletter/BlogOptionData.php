<?php

namespace App\DataTransferObjects\Newsletter;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class BlogOptionData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public string $locale,
    ) {}
}
