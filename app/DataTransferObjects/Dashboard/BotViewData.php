<?php

namespace App\DataTransferObjects\Dashboard;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class BotViewData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $matched_fragment,
        public int $hits,
        public string $last_seen_at,
    ) {}
}
