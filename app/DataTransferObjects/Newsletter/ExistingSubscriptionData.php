<?php

namespace App\DataTransferObjects\Newsletter;

use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class ExistingSubscriptionData
{
    /**
     * @param  'daily'|'weekly'  $frequency
     */
    public function __construct(
        public int $blog_id,
        #[LiteralTypeScriptType("'daily' | 'weekly'")]
        public string $frequency,
        public ?string $send_time,
        public ?string $send_time_weekend,
        public ?int $send_day,
    ) {}
}
