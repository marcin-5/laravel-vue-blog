<?php

namespace App\DataTransferObjects;

use Spatie\TypeScriptTransformer\Attributes\Optional;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class PublicPostDetailData
{
    /**
     * @param  list<array{id: int, title: string, contentHtml: string}>  $extensions
     * @param  list<array{id: int, blog_id: int, related_post_id: int, reason: ?string, excerpt: ?string, display_order: int, blog_slug: ?string, blog_main_domain: ?string, related_post: ?array{id: int, title: string, slug: string}}>  $relatedPosts
     * @param  list<array{id: int, title: string, url: string, description: ?string, reason: ?string, display_order: int}>  $externalLinks
     * @param  list<array{id: int, name: string, slug: string}>  $tags
     * @param  list<PublicThreadData>  $threads
     */
    public function __construct(
        public int $id,
        public string $title,
        public string $slug,
        public string $author,
        public ?string $author_email,
        public ?string $private_message_url,
        public string $summaryHtml,
        public string $contentHtml,
        public ?string $published_at,
        #[LiteralTypeScriptType("'public' | 'registered' | 'unlisted' | 'extension' | 'restricted'")]
        public string $visibility,
        public bool $allow_comments,
        public int $comments_max_depth,
        #[Optional]
        public array $threads,
        public ?string $excerpt,
        public ?string $summary,
        public array $extensions,
        public array $relatedPosts,
        public array $externalLinks,
        #[Optional]
        public array $tags = [],
    ) {}
}
