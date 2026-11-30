<?php

use App\Enums\MarkdownProfile;
use App\Services\MarkdownService;

it('converts null to empty string', function () {
    $service = new MarkdownService;

    $result = $service->convertToHtml(null);

    expect($result)->toBe('');
});

it('converts empty string to empty string', function () {
    $service = new MarkdownService;

    $result = $service->convertToHtml('');

    expect($result)->toBe('');
});

it('converts basic markdown to html', function () {
    $service = new MarkdownService;

    $result = $service->convertToHtml('**bold**');

    expect($result)->toContain('<strong>bold</strong>');
});

it('stores purifier definitions in application storage', function () {
    $service = new MarkdownService;

    $service->convertToHtml('**bold**');

    expect(is_dir(storage_path('framework/cache/htmlpurifier')))->toBeTrue();
});

it('converts markdown with links', function () {
    $service = new MarkdownService;

    $result = $service->convertToHtml('[link](https://example.com)');

    expect($result)
        ->toContain('<a')
        ->toContain('href="https://example.com"')
        ->toContain('link</a>');
});

it('preserves id attribute in headers', function () {
    $service = new MarkdownService;

    // The user's input: raw HTML with id in header
    $markdown = '<h2 id="czesc-i">Część I: Spektrum zdrowia – od otwartości do paranoi</h2>';
    $result = $service->convertToHtml($markdown);

    // Assert that the id is present
    expect($result)->toContain('id="czesc-i"');
});

it('preserves id attribute in h2 tag using markdown syntax', function () {
    $service = new MarkdownService;

    // Standard markdown H2
    $markdown = '## Część I: Spektrum zdrowia – od otwartości do paranoi {#czesc-i}';
    $result = $service->convertToHtml($markdown);

    // Assert that the id is present
    expect($result)->toContain('id="czesc-i"');
});

it('preserves id attribute from markdown extra syntax', function () {
    $service = new MarkdownService;

    $markdown = '## Header {#some-id}';
    $result = $service->convertToHtml($markdown);

    expect($result)->toContain('id="some-id"');
});

it('preserves class attribute from markdown extra syntax', function () {
    $service = new MarkdownService;

    $markdown = '## Header {.some-class}';
    $result = $service->convertToHtml($markdown);

    expect($result)->toContain('class="some-class"');
});

it('preserves the current target blank behavior for each markdown profile', function () {
    $service = new MarkdownService;
    $markdown = '[link](https://example.com)';

    $previewHtml = $service->convertToHtml($markdown, MarkdownProfile::Preview);
    $modelContentHtml = $service->convertToHtml($markdown, MarkdownProfile::ModelContent);

    expect($previewHtml)->toContain('target="_blank"')
        ->and($modelContentHtml)->not->toContain('target="_blank"');
});

it('sanitizes unsafe html for each markdown profile', function () {
    $service = new MarkdownService;

    foreach ([MarkdownProfile::Preview, MarkdownProfile::ModelContent] as $profile) {
        $unsafeHtml = $service->convertToHtml('<script>alert("unsafe")</script>', $profile);
        $safeHtml = $service->convertToHtml('**safe**', $profile);

        expect($unsafeHtml)->not->toContain('<script')
            ->and($safeHtml)->toContain('<strong>safe</strong>');
    }
});

it('memoizes html by markdown content and profile', function () {
    $service = new MarkdownService;
    $markdown = '[link](https://example.com)';

    $previewHtml = $service->convertToHtml($markdown, MarkdownProfile::Preview);
    $service->convertToHtml($markdown, MarkdownProfile::Preview);
    $modelContentHtml = $service->convertToHtml($markdown, MarkdownProfile::ModelContent);

    $rendered = (new ReflectionProperty(MarkdownService::class, 'rendered'))->getValue($service);

    expect($previewHtml)->not->toBe($modelContentHtml)
        ->and($rendered)->toHaveCount(2);
});

it('reuses the initialized parser across multiple conversions', function () {
    $service = new MarkdownService;
    $parserProperty = new ReflectionProperty(MarkdownService::class, 'parsedown');
    $parser = $parserProperty->getValue($service);

    foreach (range(1, 10) as $number) {
        $service->convertToHtml("## Heading $number", MarkdownProfile::Preview);
    }

    expect($parserProperty->getValue($service))->toBe($parser);
});

it('resolves one markdown service instance within a container scope', function () {
    $first = app(MarkdownService::class);

    expect(app(MarkdownService::class))->toBe($first);
});
