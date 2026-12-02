<?php

namespace App\DataTransferObjects\Admin;

use Spatie\TypeScriptTransformer\Attributes\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class CategoryRowData
{
    /**
     * @param  string|array<string, string>  $name
     */
    public function __construct(
        public int $id,
        public string|array $name,
        public string $slug,
        #[Optional]
        public int $blogs_count,
    ) {}
}
