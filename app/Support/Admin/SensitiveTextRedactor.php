<?php

declare(strict_types=1);

namespace App\Support\Admin;

use Illuminate\Support\Str;

final class SensitiveTextRedactor
{
    public function redact(string $value): string
    {
        $value = preg_replace(
            '/(["\']?(?:password|passwd|passphrase|token|access[_-]?token|refresh[_-]?token|api[_-]?key|secret|authorization|cookie|set-cookie|csrf|_token)["\']?\s*[:=]\s*)(?:"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'|[^,;}\]]+)/i',
            '$1[REDACTED]',
            $value,
        ) ?? $value;

        return preg_replace('/\bBearer\s+[A-Za-z0-9._~+\/-]+=*/i', 'Bearer [REDACTED]', $value) ?? $value;
    }

    public function truncate(string $value, int $maximumLength): string
    {
        if (Str::length($value) <= $maximumLength) {
            return $value;
        }

        return Str::substr($value, 0, $maximumLength - 1) . '…';
    }
}
