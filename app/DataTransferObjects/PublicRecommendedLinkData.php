<?php

namespace App\DataTransferObjects;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class PublicRecommendedLinkData
{
    public function __construct(
        public int $id,
        public string $url,
        public ?string $name,
        public ?string $description,
    ) {}
}
