<?php

namespace App\DataTransferObjects\Blogger;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class GroupOwnerData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
    ) {}
}
