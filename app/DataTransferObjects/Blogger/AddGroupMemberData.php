<?php

namespace App\DataTransferObjects\Blogger;

use App\Enums\GroupRole;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class AddGroupMemberData
{
    public function __construct(
        public string $email,
        public GroupRole $role,
    ) {}
}
