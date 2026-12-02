<?php

namespace App\DataTransferObjects\Dashboard;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class PostTimelineData
{
    /**
     * @param  array{total: int, year: int, half_year: int, month: int, week: int, day: int}  $views
     */
    public function __construct(
        public int $id,
        public string $title,
        public string $published_at,
        public array $views,
    ) {}
}
