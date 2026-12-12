<?php

declare(strict_types=1);

namespace App\Support\Admin;

final class ExceptionPreviewBuilder
{
    private const int MAXIMUM_LENGTH = 500;

    public function __construct(private readonly SensitiveTextRedactor $textRedactor)
    {
    }

    public function build(string $exception): string
    {
        $firstLine = preg_split('/\r\n|\r|\n/', $exception, 2)[0] ?? '';
        $firstLine = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $firstLine) ?? $firstLine;
        $firstLine = trim(preg_replace('/\s+/u', ' ', $firstLine) ?? $firstLine);

        return $this->textRedactor->truncate(
            $this->textRedactor->redact($firstLine),
            self::MAXIMUM_LENGTH,
        );
    }
}
