<?php

namespace App\Http\Resources;

use App\Services\MottoSelector;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicBlogDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     *
     * @see \App\DataTransferObjects\PublicBlogDetailData
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'main_domain' => $this->main_domain,
            'url' => $this->public_url,
            'motto' => $this->motto,
            'displayedMotto' => app(MottoSelector::class)->select($this->motto),
            'theme' => $this->theme,
            'descriptionHtml' => $this->markdown_description_html ?? '',
            'aboutHtml' => $this->markdown_about_html ?? '',
            'footerHtml' => $this->markdown_footer_html ?? '',
            'authorName' => $this->user?->name,
            'authorEmail' => $this->user?->email,
            'sidebar' => (int) ($this->sidebar ?? 0),
            'allowMultipleTagFiltering' => (bool) $this->allow_multiple_tag_filtering,
        ];
    }
}
