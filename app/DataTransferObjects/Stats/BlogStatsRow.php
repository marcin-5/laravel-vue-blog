<?php

namespace App\DataTransferObjects\Stats;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class BlogStatsRow
{
    public function __construct(
        public int $blog_id,
        public string $name,
        public int $owner_id,
        public string $owner_name,
        public int $views,
        public int $unique_views,
        public int $post_views,
        public int $unique_post_views,
        public int $markdown_views,
    ) {}

    public static function fromRow(object $row): self
    {
        return new self(
            blog_id: (int) $row->blog_id,
            name: (string) $row->name,
            owner_id: (int) $row->owner_id,
            owner_name: (string) ($row->owner_name ?? ''),
            views: (int) $row->views,
            unique_views: (int) ($row->unique_views ?? 0),
            post_views: (int) $row->post_views,
            unique_post_views: (int) ($row->unique_post_views ?? 0),
            markdown_views: (int) ($row->markdown_views ?? 0),
        );
    }

    /**
     * @return array{blog_id: int, name: string, owner_id: int, owner_name: string, views: int, unique_views: int, post_views: int, unique_post_views: int, markdown_views: int}
     */
    public function toArray(): array
    {
        return [
            'blog_id' => $this->blog_id,
            'name' => $this->name,
            'owner_id' => $this->owner_id,
            'owner_name' => $this->owner_name,
            'views' => $this->views,
            'unique_views' => $this->unique_views,
            'post_views' => $this->post_views,
            'unique_post_views' => $this->unique_post_views,
            'markdown_views' => $this->markdown_views,
        ];
    }
}
