<?php

namespace App\DataTransferObjects;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class SharedQuoteData
{
    public function __construct(
        public string $message,
        public string $author,
    ) {}
}
