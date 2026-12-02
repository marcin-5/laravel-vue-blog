<?php

declare(strict_types=1);

namespace App\DataTransferObjects;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class PublicBlogChromeData
{
    /**
     * @param  array{prevPost: ?array{title: string, slug: string, url: string}, nextPost: ?array{title: string, slug: string, url: string}, landingUrl: string, recommendedLinksUrl: ?string, isLandingPage: bool, isGroup: bool, breadcrumbs: list<array{label: string, url: ?string, is_external?: bool}>}|null  $navigation
     */
    public function __construct(
        public string $locale,
        public int $sidebar,
        public ?string $sidebarPosition,
        public ?array $navigation,
        public ?string $footerHtml,
    ) {}

    /**
     * @return array{locale: string, sidebar: int, sidebarPosition: ?string, navigation: ?array{prevPost: ?array{title: string, slug: string, url: string}, nextPost: ?array{title: string, slug: string, url: string}, landingUrl: string, recommendedLinksUrl: ?string, isLandingPage: bool, isGroup: bool, breadcrumbs: list<array{label: string, url: ?string, is_external?: bool}>}, footerHtml: ?string}
     */
    public function toArray(): array
    {
        return [
            'locale' => $this->locale,
            'sidebar' => $this->sidebar,
            'sidebarPosition' => $this->sidebarPosition,
            'navigation' => $this->navigation,
            'footerHtml' => $this->footerHtml,
        ];
    }
}
