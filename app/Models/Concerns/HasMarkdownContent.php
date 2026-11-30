<?php

namespace App\Models\Concerns;

use App\Enums\MarkdownProfile;
use App\Services\MarkdownService;

trait HasMarkdownContent
{
    /**
     * Accessor to get Markdown content rendered as HTML.
     */
    public function getContentHtmlAttribute(): string
    {
        return $this->renderMarkdown((string) ($this->content ?? ''));
    }

    /**
     * Helper to render markdown content to HTML.
     */
    protected function renderMarkdown(string $content): string
    {
        if ($content === '') {
            return '';
        }

        return app(MarkdownService::class)->convertToHtml($content, MarkdownProfile::ModelContent);
    }

    /**
     * Accessor to get Markdown footer rendered as HTML.
     */
    public function getFooterHtmlAttribute(): string
    {
        return $this->renderMarkdown((string) ($this->footer ?? ''));
    }
}
