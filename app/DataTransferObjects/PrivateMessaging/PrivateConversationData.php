<?php

namespace App\DataTransferObjects\PrivateMessaging;

use Spatie\TypeScriptTransformer\Attributes\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class PrivateConversationData
{
    /**
     * @param  ConversationSourceData|null  $source
     * @param  array{id: int, name: string}|null  $initiator
     * @param  array{id: int, name: string}|null  $owner
     * @param  list<array{id: int, private_conversation_id: int, user_id: int, content: string, author?: array{id: int, name: string}, created_at: ?string, updated_at: ?string, can_edit: bool}>  $messages
     */
    public function __construct(
        public int $id,
        public ?int $blog_id,
        public ?int $group_id,
        public ?int $post_id,
        public string $subject,
        public ?ConversationSourceData $source,
        #[Optional]
        public ?array $initiator,
        #[Optional]
        public ?array $owner,
        #[Optional]
        public ?int $messages_count,
        #[Optional]
        public array $messages,
        public ?bool $email_notifications,
        public ?string $created_at,
        public ?string $updated_at,
    ) {}
}
