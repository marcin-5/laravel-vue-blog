<?php

namespace App\DataTransferObjects\Dashboard;

use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class SeoTitleIssueData
{
    /**
     * @param  'blog'|'post'  $type
     */
    public function __construct(
        #[LiteralTypeScriptType("'blog' | 'post'")]
        public string $type,
        public int $blog_id,
        public ?int $post_id,
        public string $blog_name,
        public string $title,
        public int $length,
        public string $edit_url,
    ) {}
}
