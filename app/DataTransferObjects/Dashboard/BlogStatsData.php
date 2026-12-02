<?php

namespace App\DataTransferObjects\Dashboard;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class BlogStatsData
{
    public function __construct(
        public int $id,
        public string $name,
        public int $posts_count,
        public int $lifetime_views,
        public int $daily_subscriptions_count,
        public int $weekly_subscriptions_count,
    ) {}
}
