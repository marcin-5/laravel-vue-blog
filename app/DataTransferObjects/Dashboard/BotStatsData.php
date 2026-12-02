<?php

namespace App\DataTransferObjects\Dashboard;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class BotStatsData
{
    /**
     * @param  list<BotViewData>  $last_seen
     * @param  list<BotViewData>  $top_hits
     */
    public function __construct(
        public array $last_seen,
        public array $top_hits,
        public int $total_hits,
    ) {}
}
