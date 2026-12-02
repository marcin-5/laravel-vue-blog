<?php

namespace App\DataTransferObjects;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class PublicRecommendedLinkCategoryData
{
    /**
     * @param  list<PublicRecommendedLinkData>  $recommendedLinks
     */
    public function __construct(
        public int $id,
        public string $name,
        public array $recommendedLinks,
    ) {}
}
