<?php

use App\Models\Post;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\get;

function assertSingleMetaDescription(string $html): void
{
    preg_match_all('/<meta\b(?=[^>]*\bname=["\']description["\'])[^>]*>/i', $html, $matches);

    expect($matches[0])->toHaveCount(1);
}

function parsePublicHtml(string $html): DOMDocument
{
    $previousInternalErrors = libxml_use_internal_errors(true);

    try {
        $document = new DOMDocument;
        $document->loadHTML($html);

        return $document;
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($previousInternalErrors);
    }
}

/**
 * @return list<string>
 */
function extractFontPreloadHrefs(string $html): array
{
    $document = parsePublicHtml($html);
    $fontLinks = (new DOMXPath($document))->query('//link[@rel="preload"][@as="font"]');

    if ($fontLinks === false) {
        return [];
    }

    return array_map(
        static fn(DOMElement $link): string => $link->getAttribute('href'),
        iterator_to_array($fontLinks),
    );
}

test('home page has a single meta description', function () {
    $response = get(route('home'));

    $response->assertSuccessful();

    $html = $response->getContent();

    assertSingleMetaDescription($html);
});

test('home page renders visible content with server-side rendering', function () {
    $blog = createBlog([
        'name' => 'SSR Visible Home Blog',
        'slug' => 'ssr-visible-home-blog',
        'is_published' => true,
        'locale' => config('app.locale'),
    ]);

    $response = get(route('home'));

    $response->assertSuccessful();

    $document = parsePublicHtml($response->getContent());
    $app = (new DOMXPath($document))->query('//*[@id="app"]')->item(0);

    expect($app?->getAttribute('data-server-rendered'))->toBe('true');
    expect($app?->textContent)->toContain($blog->name);
});

test('application pages skip server-side rendering', function () {
    config([
        'inertia.ssr.enabled' => true,
        'inertia.ssr.ensure_bundle_exists' => false,
    ]);
    Http::fake();

    $response = get(route('login'));

    $response->assertSuccessful();
    Http::assertNothingSent();
});

test('home page preloads only critical font assets', function () {
    $response = get(route('home'));

    $response->assertSuccessful();

    $fontPreloadHrefs = extractFontPreloadHrefs($response->getContent());
    $preloadedAssets = implode("\n", $fontPreloadHrefs);

    expect(count($fontPreloadHrefs))->toBeLessThan(20);
    expect($preloadedAssets)->toContain('cinzel-latin-700-normal');
    expect($preloadedAssets)->toContain('overpass-latin-wght-normal');
    expect($preloadedAssets)->not->toContain('inter-latin-wght-normal');
});

test('about page has a single meta description', function () {
    $response = get(route('about'));

    $response->assertSuccessful();

    $html = $response->getContent();

    // dd($html);

    assertSingleMetaDescription($html);
});

test('contact page has a single meta description', function () {
    $response = get(route('contact'));

    $response->assertSuccessful();

    $html = $response->getContent();

    // dd($html);

    assertSingleMetaDescription($html);
});

test('public blog landing page has a single meta description', function () {
    $blog = createBlog([
        'is_published' => true,
    ]);

    $response = get(getBlogUrl($blog));

    $response->assertSuccessful();

    $html = $response->getContent();

    // dd($html);

    assertSingleMetaDescription($html);
});

test('public blog landing page renders visible content with server-side rendering', function () {
    $blog = createBlog([
        'name' => 'SSR Visible Blog Landing',
        'slug' => 'ssr-visible-blog-landing',
        'is_published' => true,
        'locale' => config('app.locale'),
    ]);

    $response = get(getBlogUrl($blog));

    $response->assertSuccessful();

    $document = parsePublicHtml($response->getContent());
    $app = (new DOMXPath($document))->query('//*[@id="app"]')->item(0);

    expect($app?->getAttribute('data-server-rendered'))->toBe('true');
    expect($app?->textContent)->toContain($blog->name);
});

test('public blog landing page preloads only its critical font assets', function () {
    $blog = createBlog([
        'is_published' => true,
        'locale' => config('app.locale'),
    ]);

    $response = get(getBlogUrl($blog));

    $response->assertSuccessful();

    $fontPreloadHrefs = extractFontPreloadHrefs($response->getContent());
    $preloadedAssets = implode("\n", $fontPreloadHrefs);

    expect(count($fontPreloadHrefs))->toBeLessThan(20);
    expect($preloadedAssets)->toContain('recursive-latin-wght-normal');
    expect($preloadedAssets)->toContain('overpass-latin-wght-normal');
    expect($preloadedAssets)->toContain('figtree-latin-wght-normal');
    expect($preloadedAssets)->not->toContain('inter-latin-wght-normal');
});

test('public blog post page has a single meta description', function () {
    $blog = createBlog([
        'is_published' => true,
    ]);

    $post = Post::factory()->create([
        'blog_id' => $blog->id,
        'visibility' => Post::VIS_PUBLIC,
        'is_published' => true,
    ]);

    $response = get(getBlogUrl($blog, "/{$post->slug}"));

    $response->assertSuccessful();

    $html = $response->getContent();

    // dd($html);

    assertSingleMetaDescription($html);
});
