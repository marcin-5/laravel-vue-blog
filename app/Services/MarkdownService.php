<?php

namespace App\Services;

use App\Enums\MarkdownProfile;
use HTMLPurifier;
use HTMLPurifier_Config;
use ParsedownExtra;

class MarkdownService
{
    private ParsedownExtra $parsedown;

    /** @var array<string, HTMLPurifier> */
    private array $purifiers = [];

    /** @var array<string, string> */
    private array $rendered = [];

    public function __construct()
    {
        $this->parsedown = new ParsedownExtra;
        // Allow raw HTML in Markdown (we will sanitize with HTMLPurifier afterwards)
        if (method_exists($this->parsedown, 'setSafeMode')) {
            $this->parsedown->setSafeMode(false);
        }

        $cachePath = config('app.htmlpurifier.cache_path');
        if (!is_dir($cachePath)) {
            mkdir($cachePath, 0775, true);
        }
    }

    public function preview(string $content): array
    {
        return [
            'html' => $this->convertToHtml($content),
        ];
    }

    public function convertToHtml(?string $markdown, MarkdownProfile $profile = MarkdownProfile::Preview): string
    {
        if ($markdown === null) {
            return '';
        }

        $cacheKey = hash('sha256', $profile->value . "\0" . $markdown);
        if (array_key_exists($cacheKey, $this->rendered)) {
            return $this->rendered[$cacheKey];
        }

        $html = $this->parsedown->text($markdown);

        return $this->rendered[$cacheKey] = $this->purifierFor($profile)->purify($html);
    }

    private function purifierFor(MarkdownProfile $profile): HTMLPurifier
    {
        if (!isset($this->purifiers[$profile->value])) {
            $cachePath = config('app.htmlpurifier.cache_path');

            $config = HTMLPurifier_Config::createDefault();
            $config->set('Cache.SerializerPath', $cachePath);
            $config->set('HTML.SafeIframe', false);
            $config->set('URI.SafeIframeRegexp', null);
            $config->set('CSS.AllowedProperties', []);
            $config->set('HTML.TargetBlank', $profile->targetBlank());
            $config->set('Attr.EnableID', true);

            $this->purifiers[$profile->value] = new HTMLPurifier($config);
        }

        return $this->purifiers[$profile->value];
    }
}
