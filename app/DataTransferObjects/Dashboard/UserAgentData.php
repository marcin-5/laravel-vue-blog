<?php

namespace App\DataTransferObjects\Dashboard;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class UserAgentData
{
    public function __construct(
        public int $id,
        public string $name,
    ) {}
}
