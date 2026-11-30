<?php

namespace App\Http\Resources;

use App\Http\Controllers\Concerns\FormatsDatesForLocale;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicPostResource extends JsonResource
{
    use FormatsDatesForLocale;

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
