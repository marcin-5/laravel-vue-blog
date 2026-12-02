<?php

namespace App\Http\Resources;

use App\Http\Controllers\Concerns\FormatsDatesForLocale;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicPostResource extends JsonResource
{
    use FormatsDatesForLocale;

    /**
     * @return array{id: int, title: string, slug: string, excerpt: string, published_at: ?string, tags?: array<int, array{id: int, name: string, slug: string}>}
     *
     * @see \App\DataTransferObjects\PublicPostData
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->markdown_excerpt_html ?? '',
            'published_at' => $this->published_at?->format('Y-m-d'),
            'tags' => TagResource::collection($this->whenLoaded('tags')),
        ];
    }
}
