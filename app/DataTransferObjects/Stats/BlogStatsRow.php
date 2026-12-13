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
        public ?int $views,
        public int $total_views,
        public ?int $unique_views,
        public int $total_unique_views,
        public ?int $post_views,
        public int $total_post_views,
        public ?int $unique_post_views,
        public int $total_unique_post_views,
        public ?int $markdown_views,
        public int $total_markdown_views,
    ) {}

    public static function fromRow(object $row): self
    {
        return new self(
            blog_id: (int) $row->blog_id,
            name: (string) $row->name,
            owner_id: (int) $row->owner_id,
            owner_name: (string) ($row->owner_name ?? ''),
            views: $row->views === null ? null : (int) $row->views,
            total_views: (int) ($row->total_views ?? 0),
            unique_views: $row->unique_views === null ? null : (int) $row->unique_views,
            total_unique_views: (int) ($row->total_unique_views ?? 0),
            post_views: $row->post_views === null ? null : (int) $row->post_views,
            total_post_views: (int) ($row->total_post_views ?? 0),
            unique_post_views: $row->unique_post_views === null ? null : (int) $row->unique_post_views,
            total_unique_post_views: (int) ($row->total_unique_post_views ?? 0),
            markdown_views: $row->markdown_views === null ? null : (int) $row->markdown_views,
            total_markdown_views: (int) ($row->total_markdown_views ?? 0),
        );
    }

    /**
     * @return array{
     *     blog_id: int,
     *     name: string,
     *     owner_id: int,
     *     owner_name: string,
     *     views: ?int,
     *     total_views: int,
     *     unique_views: ?int,
     *     total_unique_views: int,
     *     post_views: ?int,
     *     total_post_views: int,
     *     unique_post_views: ?int,
     *     total_unique_post_views: int,
     *     markdown_views: ?int,
     *     total_markdown_views: int
     * }
     */
    public function toArray(): array
    {
        return [
            'blog_id' => $this->blog_id,
            'name' => $this->name,
            'owner_id' => $this->owner_id,
            'owner_name' => $this->owner_name,
            'views' => $this->views,
            'total_views' => $this->total_views,
            'unique_views' => $this->unique_views,
            'total_unique_views' => $this->total_unique_views,
            'post_views' => $this->post_views,
            'total_post_views' => $this->total_post_views,
            'unique_post_views' => $this->unique_post_views,
            'total_unique_post_views' => $this->total_unique_post_views,
            'markdown_views' => $this->markdown_views,
            'total_markdown_views' => $this->total_markdown_views,
        ];
    }
}
