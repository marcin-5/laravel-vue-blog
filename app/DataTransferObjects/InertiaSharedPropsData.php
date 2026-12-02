<?php

namespace App\DataTransferObjects;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class InertiaSharedPropsData
{
    /**
     * @param  list<SharedUserGroupData>  $userGroups
     * @param  array<string, string>  $errors
     */
    public function __construct(
        public string $name,
        public SharedQuoteData $quote,
        public SharedAuthData $auth,
        public array $errors,
        public bool $registrationEnabled,
        public array $userGroups,
        public string $locale,
        public string $mainDomain,
        public ?string $currentBlogSlug,
        public bool $sidebarOpen,
        public string $appearance,
    ) {}
}
