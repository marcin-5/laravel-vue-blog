<?php

namespace App\DataTransferObjects\Blogger;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class ManagedGroupData
{
    /**
     * @param  list<ManagedPostData>  $posts
     */
    public function __construct(
        public int $id,
        public int $user_id,
        public string $name,
        public string $slug,
        public ?string $content,
        public ?string $footer,
        public bool $is_published,
        public bool $allow_registration,
        public string $locale,
        public bool $can_edit,
        public ?int $sidebar,
        public ?int $page_size,
        public ?BlogThemeData $theme,
        public array $posts,
        public ?string $created_at,
    ) {}
}
