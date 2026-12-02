<?php

namespace App\DataTransferObjects;

use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class PublicThreadData
{
    /**
     * @param  array{id: int, name: string}|null  $author
     */
    public function __construct(
        public int $id,
        public int $post_id,
        public int $user_id,
        public string $title,
        #[LiteralTypeScriptType("'public' | 'registered'")]
        public string $visibility,
        public bool $is_locked,
        #[Optional]
        public ?array $author,
        #[Optional]
        public ?int $comments_count,
        public ?string $created_at,
        public ?string $updated_at,
    ) {}
}
