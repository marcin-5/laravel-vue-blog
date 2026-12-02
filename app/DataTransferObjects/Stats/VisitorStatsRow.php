<?php

namespace App\DataTransferObjects\Stats;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class VisitorStatsRow
{
    public function __construct(
        public string $visitor_label,
        public int $blog_views,
        public int $post_views,
        public int $views,
        public int $lifetime_views,
        public ?string $user_agent,
        public ?string $last_seen_at = null,
        public ?string $row_id = null,
    ) {
    }

    public static function fromRow(object $row): self
    {
        return new self(
            visitor_label: (string) $row->visitor_label,
            blog_views: (int) $row->blog_views,
            post_views: (int) $row->post_views,
            views: (int) $row->views,
            lifetime_views: (int) $row->lifetime_views,
            user_agent: isset($row->user_agent) ? (string) $row->user_agent : null,
            last_seen_at: isset($row->last_seen_at) ? (string) $row->last_seen_at : null,
            row_id: isset($row->row_id) ? (string) $row->row_id : null,
        );
    }

    /**
     * @return array{visitor_label: string, blog_views: int, post_views: int, views: int, lifetime_views: int, user_agent: ?string, last_seen_at: ?string, row_id: ?string}
     */
    public function toArray(): array
    {
        return [
            'visitor_label' => $this->visitor_label,
            'blog_views' => $this->blog_views,
            'post_views' => $this->post_views,
            'views' => $this->views,
            'lifetime_views' => $this->lifetime_views,
            'user_agent' => $this->user_agent,
            'last_seen_at' => $this->last_seen_at,
            'row_id' => $this->row_id,
        ];
    }
}
