<?php

namespace App\DataTransferObjects;

use Spatie\TypeScriptTransformer\Attributes\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class PublicPostData
{
    /**
     * @param  list<array{id: int, name: string, slug: string}>  $tags
     */
    public function __construct(
        public int $id,
        public string $title,
        public string $slug,
        public string $excerpt,
        public ?string $published_at,
        #[Optional]
        public array $tags = [],
    ) {}
}
