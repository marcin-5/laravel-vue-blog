<?php

namespace App\DataTransferObjects;

use Spatie\TypeScriptTransformer\Attributes\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class CommentData
{
    /**
     * @param  array{id: int, name: string}|null  $user
     * @param  list<CommentData>  $children
     */
    public function __construct(
        public int $id,
        public int $thread_id,
        public int $user_id,
        public ?int $parent_id,
        public string $content,
        public int $depth,
        #[Optional]
        public ?array $user,
        public ?string $created_at,
        public ?string $updated_at,
        #[Optional]
        public array $children,
    ) {}
}
