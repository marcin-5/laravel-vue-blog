<?php

namespace App\DataTransferObjects\Blogger;

use App\Enums\GroupRole;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class ChangeGroupMemberRoleData
{
    public function __construct(
        public GroupRole $role,
    ) {}
}
