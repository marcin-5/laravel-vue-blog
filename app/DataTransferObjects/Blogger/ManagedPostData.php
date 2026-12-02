<?php

namespace App\DataTransferObjects\Blogger;

use Spatie\TypeScriptTransformer\Attributes\Optional;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class ManagedPostData
{
    /**
     * @param  list<array{id: int, title: string, excerpt: ?string, content: ?string, attachment: array{display_order: int}}>  $extensions
     * @param  list<array{id: int, blog_id: int, related_post_id: int, reason: ?string, display_order: int, related_post?: array{id: int, title: string, slug: string}}>  $related_posts
     * @param  list<array{id: int, post_id: int, title: string, url: string, description: ?string, reason: ?string, display_order: int}>  $external_links
     * @param  list<array{id: int, blog_id: int, name: string, slug: string}>  $tags
     */
    public function __construct(
        public int $id,
        public ?int $blog_id,
        public ?int $group_id,
        #[Optional]
        public ?string $seo_title,
        public string $title,
        public string $slug,
        public ?string $excerpt,
        #[Optional]
        public ?string $summary,
        #[Optional]
        public ?string $content,
        public bool $is_published,
        #[LiteralTypeScriptType("'public' | 'registered' | 'unlisted' | 'extension' | 'restricted'")]
        public string $visibility,
        #[Optional]
        public bool $allow_comments,
        #[Optional]
        public int $comments_max_depth,
        public ?string $published_at,
        public ?string $created_at,
        #[Optional]
        public array $extensions = [],
        #[Optional]
        public array $related_posts = [],
        #[Optional]
        public array $external_links = [],
        #[Optional]
        public array $tags = [],
    ) {}
}
