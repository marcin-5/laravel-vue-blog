<?php

namespace App\DataTransferObjects\Blogger;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class ManagedBlogData
{
    /**
     * @param  list<ManagedCategoryData>  $categories
     * @param  list<ManagedPostData>  $posts
     * @param  array{content: ?string}|null  $landing_page
     */
    public function __construct(
        public int $id,
        public int $user_id,
        public string $name,
        public ?string $seo_title,
        public ?string $seo_description,
        public ?string $about_seo_description,
        public ?string $contact_seo_description,
        public string $slug,
        public ?string $description,
        public ?string $motto,
        public ?string $footer,
        public ?string $about,
        public bool $is_published,
        public bool $allow_multiple_tag_filtering,
        public string $locale,
        public ?int $sidebar,
        public ?int $page_size,
        public ?string $creation_date,
        public ?string $main_domain,
        public ?string $created_at,
        public array $categories,
        public array $posts,
        public ?BlogThemeData $theme,
        public ?array $landing_page,
    ) {}
}
