<?php

namespace App\DataTransferObjects\Stats;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class PostStatsRow
{
    public function __construct(
        public int $post_id,
        public string $title,
        public ?int $views,
        public int $total_views,
        public ?int $unique_views,
        public int $total_unique_views,
        public ?int $bot_views,
        public int $total_bot_views,
        public ?int $anonymous_views,
        public int $total_anonymous_views,
        public ?int $markdown_views,
        public int $total_markdown_views,
    ) {}

    public static function fromRow(object $row): self
    {
        return new self(
            post_id: (int) $row->post_id,
            title: (string) $row->title,
            views: $row->views === null ? null : (int) $row->views,
            total_views: (int) ($row->total_views ?? 0),
            unique_views: $row->unique_views === null ? null : (int) $row->unique_views,
            total_unique_views: (int) ($row->total_unique_views ?? 0),
            bot_views: $row->bot_views === null ? null : (int) $row->bot_views,
            total_bot_views: (int) ($row->total_bot_views ?? 0),
            anonymous_views: $row->anonymous_views === null ? null : (int) $row->anonymous_views,
            total_anonymous_views: (int) ($row->total_anonymous_views ?? 0),
            markdown_views: $row->markdown_views === null ? null : (int) $row->markdown_views,
            total_markdown_views: (int) ($row->total_markdown_views ?? 0),
        );
    }

    /**
     * @return array{
     *     post_id: int,
     *     title: string,
     *     views: ?int,
     *     total_views: int,
     *     unique_views: ?int,
     *     total_unique_views: int,
     *     bot_views: ?int,
     *     total_bot_views: int,
     *     anonymous_views: ?int,
     *     total_anonymous_views: int,
     *     markdown_views: ?int,
     *     total_markdown_views: int
     * }
     */
    public function toArray(): array
    {
        return [
            'post_id' => $this->post_id,
            'title' => $this->title,
            'views' => $this->views,
            'total_views' => $this->total_views,
            'unique_views' => $this->unique_views,
            'total_unique_views' => $this->total_unique_views,
            'bot_views' => $this->bot_views,
            'total_bot_views' => $this->total_bot_views,
            'anonymous_views' => $this->anonymous_views,
            'total_anonymous_views' => $this->total_anonymous_views,
            'markdown_views' => $this->markdown_views,
            'total_markdown_views' => $this->total_markdown_views,
        ];
    }
}
