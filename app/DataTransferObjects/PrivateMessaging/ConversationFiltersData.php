<?php

namespace App\DataTransferObjects\PrivateMessaging;

use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class ConversationFiltersData
{
    /**
     * @param  'blog'|'group'  $context
     * @param  'subject'|'created_at'|'updated_at'  $sort_by
     * @param  'asc'|'desc'  $sort_dir
     */
    public function __construct(
        #[LiteralTypeScriptType("'blog' | 'group'")]
        public string $context,
        public ?int $context_id,
        #[LiteralTypeScriptType("'subject' | 'created_at' | 'updated_at'")]
        public string $sort_by,
        #[LiteralTypeScriptType("'asc' | 'desc'")]
        public string $sort_dir,
        public int $per_page,
    ) {}
}
