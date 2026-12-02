<?php

namespace App\DataTransferObjects\PrivateMessaging;

use Spatie\TypeScriptTransformer\Attributes\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class PrivateMessageData
{
    /**
     * @param  array{id: int, name: string}|null  $author
     */
    public function __construct(
        public int $id,
        public int $private_conversation_id,
        public int $user_id,
        public string $content,
        #[Optional]
        public ?array $author,
        public ?string $created_at,
        public ?string $updated_at,
        public bool $can_edit,
    ) {}
}
