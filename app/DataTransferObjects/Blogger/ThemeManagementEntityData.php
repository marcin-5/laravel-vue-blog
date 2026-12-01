<?php

namespace App\DataTransferObjects\Blogger;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
readonly class ThemeManagementEntityData
{
    public function __construct(
        public int $id,
        public string $name,
        public ?BlogThemeData $theme,
    ) {
    }

    public static function fromValues(int $id, string $name, ?array $theme): self
    {
        return new self(
            $id,
            $name,
            $theme === null ? null : BlogThemeData::fromArray($theme),
        );
    }

    /**
     * @return array{id: int, name: string, theme: array<string, mixed>|null}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'theme' => $this->theme?->toArray(),
        ];
    }
}
