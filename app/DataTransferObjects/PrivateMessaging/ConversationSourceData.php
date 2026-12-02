<?php

namespace App\DataTransferObjects\PrivateMessaging;

use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class ConversationSourceData
{
    public function __construct(
        #[LiteralTypeScriptType("'post' | 'blog' | 'group'")]
        public string $type,
        public string $label,
        public string $url,
    ) {}
}
