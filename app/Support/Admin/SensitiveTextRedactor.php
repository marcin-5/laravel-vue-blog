<?php

declare(strict_types=1);

namespace App\Support\Admin;

use Closure;
use Illuminate\Support\Str;

final class SensitiveTextRedactor
{
    public function redact(string $value): string
    {
        $value = $this->replace(
            '/(["\']?(?:(?:authorization|cookie|set-cookie)["\']?\s*:|(?:form[_-]?data|request[_-]?body)["\']?\s*[:=])\s*)[^\r\n]*/i',
            '$1[REDACTED]',
            $value,
        );

        $value = $this->replace(
            '/(["\']?cookie["\']?\s*=\s*)(?:"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'|[^,;}\]\r\n]+)/i',
            '$1[REDACTED]',
            $value,
        );

        $value = $this->replace(
            '/(["\']?(?:password|passwd|passphrase|token|access[_-]?token|refresh[_-]?token|api[_-]?key|secret|csrf[_-]?token|csrf|_token|session[_-]?id|sessionid)["\']?\s*[:=]\s*)(?:"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'|[^,;}\]\r\n]+)/i',
            '$1[REDACTED]',
            $value,
        );

        $value = $this->replace('/\bBearer\s+[A-Za-z0-9._~+\/-]+=*/i', 'Bearer [REDACTED]', $value);
        $value = $this->replaceCallback(
            '/(?<![A-F0-9:.])(?:[A-F0-9]{0,4}:){2,}[A-F0-9]{0,4}(?![A-F0-9:.])/i',
            static function (array $matches): string {
                $address = $matches[0];

                if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
                    return $address;
                }

                $segments = unpack('n*', inet_pton($address));

                if (!is_array($segments)) {
                    return $address;
                }

                return dechex($segments[1]) . ':***:' . dechex($segments[8]);
            },
            $value,
        );

        $value = $this->replaceCallback(
            '/\b(?:\d{1,3}\.){3}\d{1,3}\b/',
            static function (array $matches): string {
                $address = $matches[0];

                if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
                    return $address;
                }

                $segments = explode('.', $address);

                return $segments[0] . '.' . $segments[1] . '.***.' . $segments[3];
            },
            $value,
        );

        return $this->replace(
            '/(?<![A-Z0-9._%+-])([A-Z0-9._%+-])[A-Z0-9._%+-]*@([A-Z0-9](?:[A-Z0-9-]*[A-Z0-9])?(?:\.[A-Z0-9](?:[A-Z0-9-]*[A-Z0-9])?)+)/i',
            '$1***@$2',
            $value,
        );
    }

    private function replace(string $pattern, string $replacement, string $value): string
    {
        $result = preg_replace($pattern, $replacement, $value);

        return is_string($result) ? $result : $value;
    }

    private function replaceCallback(string $pattern, Closure $callback, string $value): string
    {
        $result = preg_replace_callback($pattern, $callback, $value);

        return is_string($result) ? $result : $value;
    }

    public function truncate(string $value, int $maximumLength): string
    {
        if (Str::length($value) <= $maximumLength) {
            return $value;
        }

        return Str::substr($value, 0, $maximumLength - 1) . '…';
    }
}
