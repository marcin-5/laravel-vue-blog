<?php

namespace App\DataTransferObjects;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class SharedTranslationsData
{
    /**
     * @param  array<string, mixed>  $messages
     */
    public function __construct(
        public string $locale,
        public array $messages,
    ) {}
}
