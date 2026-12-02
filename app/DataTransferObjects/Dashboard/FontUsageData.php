<?php

namespace App\DataTransferObjects\Dashboard;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class FontUsageData
{
    /**
     * @param  list<array{id: int, name: string}>  $bloggers
     * @param  list<array{value: string, label: string, count: int, blogs: list<string>}>  $fonts
     */
    public function __construct(
        public array $bloggers,
        public ?int $selectedBloggerId,
        public array $fonts,
    ) {}
}
