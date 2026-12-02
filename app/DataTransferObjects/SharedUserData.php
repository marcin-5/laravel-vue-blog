<?php

namespace App\DataTransferObjects;

use App\Enums\UserRole;
use Spatie\TypeScriptTransformer\Attributes\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class SharedUserData
{
    /**
     * @param  array<string, bool>  $can
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public UserRole $role,
        #[Optional]
        public ?string $avatar,
        public ?int $blog_quota,
        public ?string $locale,
        public ?string $font_nav,
        public ?string $font_body,
        public ?string $email_verified_at,
        public ?string $created_at,
        public ?string $updated_at,
        public array $can,
    ) {}
}
