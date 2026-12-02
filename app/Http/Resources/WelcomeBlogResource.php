<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WelcomeBlogResource extends JsonResource
{
    /**
     * @return array{id: int, name: string, slug: string, url: string, author: string, descriptionHtml: string, categories: list<array{id: int, slug: string, name: string}>}
     *
     * @see \App\DataTransferObjects\WelcomeBlogData
     */
    public function toArray(Request $request): array
    {
        $blogLocale = $this->locale ?: app()->getLocale();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'url' => $this->public_url,
            'author' => $this->user?->name ?? '',
            'descriptionHtml' => $this->markdown_description_html ?? '',
            'categories' => $this->categories
                ->filter(fn($c) => method_exists($c, 'hasTranslation') ? $c->hasTranslation('name', $blogLocale) : true)
                ->map(fn($c) => [
                    'id' => $c->id,
                    'slug' => $c->slug,
                    'name' => $c->getTranslation('name', $blogLocale) ?? $c->slug,
                ])->values(),
        ];
    }
}
