<?php

namespace App\DataTransferObjects\Blogger;

use App\Enums\GroupRole;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class GroupMemberData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public int $group_id,
        public GroupRole $role,
        public string $joined_at,
    ) {}
}
