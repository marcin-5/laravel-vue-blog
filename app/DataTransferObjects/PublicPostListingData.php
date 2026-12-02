<?php

declare(strict_types=1);

namespace App\DataTransferObjects;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class PublicPostListingData
{
    /**
     * @param  array{id: int, name: string, slug: string}|null  $activeTag
     * @param  list<array{id: int, name: string, slug: string}>  $activeTags
     * @param  list<array{id: int, title: string, slug: string, excerpt: string, published_at: ?string, tags: list<array{id: int, name: string, slug: string}>}>  $posts
     * @param  list<array{id: int, name: string, slug: string}>  $allTags
     * @param  array{links: list<array{url: ?string, label: string, active: bool}>, prevUrl: ?string, nextUrl: ?string, current_page: int, last_page: int, total: int}  $pagination
     */
    public function __construct(
        public AnonymousResourceCollection $posts,
        public array $pagination,
        public ?array $activeTag,
        public array $activeTags,
        #[LiteralTypeScriptType("'AND' | 'OR'")]
        public string $operator,
        public AnonymousResourceCollection $allTags,
    ) {}

    /**
     * @return array{posts: list<array{id: int, title: string, slug: string, excerpt: string, published_at: ?string, tags: list<array{id: int, name: string, slug: string}>}>, pagination: array{links: list<array{url: ?string, label: string, active: bool}>, prevUrl: ?string, nextUrl: ?string, current_page: int, last_page: int, total: int}, activeTag: ?array{id: int, name: string, slug: string}, activeTags: list<array{id: int, name: string, slug: string}>, operator: 'AND'|'OR', allTags: list<array{id: int, name: string, slug: string}>}
     */
    public function toArray(): array
    {
        return [
            'posts' => $this->posts,
            'pagination' => $this->pagination,
            'activeTag' => $this->activeTag,
            'activeTags' => $this->activeTags,
            'operator' => $this->operator,
            'allTags' => $this->allTags,
        ];
    }
}
