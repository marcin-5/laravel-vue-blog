<?php

namespace App\DataTransferObjects;

use Spatie\TypeScriptTransformer\Attributes\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class SeoData
{
    /**
     * @param  array<string, mixed>  $structuredData
     * @param  list<array{hreflang: string, href: string}>|null  $alternateLinks
     */
    public function __construct(
        public string $title,
        public string $description,
        public string $canonicalUrl,
        public string $ogImage,
        public string $ogType,
        public string $locale,
        public array $structuredData,
        #[Optional]
        public ?string $publishedTime = null,
        #[Optional]
        public ?string $modifiedTime = null,
        #[Optional]
        public ?array $alternateLinks = null,
        #[Optional]
        public ?string $robots = null,
        #[Optional]
        public ?string $bingSiteVerificationToken = null,
    ) {}

    public function toArray(): array
    {
        return array_filter([
            'title' => $this->title,
            'description' => $this->description,
            'canonicalUrl' => $this->canonicalUrl,
            'ogImage' => $this->ogImage,
            'ogType' => $this->ogType,
            'locale' => $this->locale,
            'structuredData' => $this->structuredData,
            'publishedTime' => $this->publishedTime,
            'modifiedTime' => $this->modifiedTime,
            'alternateLinks' => $this->alternateLinks,
            'robots' => $this->robots,
            'bingSiteVerificationToken' => $this->bingSiteVerificationToken,
        ], static fn($value) => $value !== null);
    }
}
