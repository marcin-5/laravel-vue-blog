<?php

namespace App\DataTransferObjects;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class SharedAuthData
{
    public function __construct(
        public ?SharedUserData $user,
    ) {}
}
