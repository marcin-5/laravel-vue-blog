<?php

namespace App\DataTransferObjects\PrivateMessaging;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class ConversationPaginationData
{
    /**
     * @param  list<array{url: ?string, label: string, active: bool}>  $links
     */
    public function __construct(
        public int $current_page,
        public int $last_page,
        public int $per_page,
        public int $total,
        public array $links,
    ) {}
}
