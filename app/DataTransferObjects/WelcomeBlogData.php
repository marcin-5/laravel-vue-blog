<?php

namespace App\DataTransferObjects;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class WelcomeBlogData
{
    /**
     * @param  list<WelcomeCategoryData>  $categories
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public string $url,
        public string $author,
        public string $descriptionHtml,
        public array $categories,
    ) {}
}
