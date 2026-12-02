<?php

namespace App\DataTransferObjects;

use App\DataTransferObjects\Blogger\BlogThemeData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class PublicBlogData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public ?string $main_domain,
        public string $url,
        public ?string $motto,
        public ?string $displayedMotto,
        public ?BlogThemeData $theme,
        public bool $allowMultipleTagFiltering,
    ) {}
}
