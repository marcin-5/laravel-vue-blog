<?php

namespace App\DataTransferObjects\Blogger;

use Spatie\TypeScriptTransformer\Attributes\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class BlogThemeData
{
    /**
     * @param array<string, string> $light
     * @param array<string, string> $dark
     */
    public function __construct(
        #[Optional]
        public array $light = [],
        #[Optional]
        public array $dark = [],
        private array $serializedTheme = [],
    ) {
    }

    /**
     * @param array<string, mixed> $theme
     */
    public static function fromArray(array $theme): self
    {
        return new self(
            is_array($theme['light'] ?? null) ? $theme['light'] : [],
            is_array($theme['dark'] ?? null) ? $theme['dark'] : [],
            $theme,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->serializedTheme;
    }
}
