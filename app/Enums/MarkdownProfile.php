<?php

namespace App\Enums;

enum MarkdownProfile: string
{
    case Preview = 'preview';
    case ModelContent = 'model-content';

    public function targetBlank(): bool
    {
        return $this === self::Preview;
    }
}
