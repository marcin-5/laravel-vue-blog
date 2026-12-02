<?php

namespace App\DataTransferObjects\Stats;

use App\Enums\StatsRange;
use App\Enums\StatsSort;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class StatsFilterData
{
    /**
     * @param  'visitor_id'|'fingerprint'  $group_by
     * @param  'all'|'bots'|'anonymous'|'markdown'  $visitor_type
     */
    public function __construct(
        public StatsRange $range,
        public StatsSort $sort,
        public int $size,
        public ?int $blogger_id,
        public ?int $blog_id,
        #[LiteralTypeScriptType("'visitor_id' | 'fingerprint'")]
        public string $group_by,
        #[LiteralTypeScriptType("'all' | 'bots' | 'anonymous' | 'markdown'")]
        public string $visitor_type,
    ) {}
}
