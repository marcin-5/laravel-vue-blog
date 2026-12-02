<?php

namespace App\DataTransferObjects\Stats;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class PostStatsRow
{
    public function __construct(
        public int $post_id,
        public string $title,
        public int $views,
        public int $unique_views,
        public int $bot_views,
        public int $anonymous_views,
        public int $markdown_views,
    ) {}

    public static function fromRow(object $row): self
    {
        return new self(
            post_id: (int) $row->post_id,
            title: (string) $row->title,
            views: (int) $row->views,
            unique_views: (int) $row->unique_views,
            bot_views: (int) ($row->bot_views ?? 0),
            anonymous_views: (int) ($row->anonymous_views ?? 0),
            markdown_views: (int) ($row->markdown_views ?? 0),
        );
    }

    /**
     * @return array{post_id: int, title: string, views: int, unique_views: int, bot_views: int, anonymous_views: int, markdown_views: int}
     */
    public function toArray(): array
    {
        return [
            'post_id' => $this->post_id,
            'title' => $this->title,
            'views' => $this->views,
            'unique_views' => $this->unique_views,
            'bot_views' => $this->bot_views,
            'anonymous_views' => $this->anonymous_views,
            'markdown_views' => $this->markdown_views,
        ];
    }
}
