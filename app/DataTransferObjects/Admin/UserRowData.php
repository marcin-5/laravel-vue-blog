<?php

namespace App\DataTransferObjects\Admin;

use App\Enums\UserRole;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class UserRowData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public UserRole $role,
        public ?int $blog_quota,
    ) {}
}
