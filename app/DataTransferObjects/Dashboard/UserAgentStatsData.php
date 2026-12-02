<?php

namespace App\DataTransferObjects\Dashboard;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class UserAgentStatsData
{
    /**
     * @param  list<UserAgentData>  $last_unique
     * @param  list<UserAgentData>  $last_added
     */
    public function __construct(
        public array $last_unique,
        public array $last_added,
    ) {}
}
