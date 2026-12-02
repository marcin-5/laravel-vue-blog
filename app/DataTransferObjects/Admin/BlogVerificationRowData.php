<?php

namespace App\DataTransferObjects\Admin;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class BlogVerificationRowData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $owner_name,
        public ?string $bing_site_verification_token,
    ) {}
}
