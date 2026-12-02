<?php

namespace App\DataTransferObjects\PrivateMessaging;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class ConversationContextOptionData
{
    public function __construct(
        public int $id,
        public string $name,
    ) {}
}
