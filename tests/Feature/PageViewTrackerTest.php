<?php

use App\Jobs\StoreAnonymousView;
use App\Jobs\StorePageView;
use App\Models\Blog;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

beforeEach(function () {
    Queue::fake();
    Cache::flush();

    $this->owner = User::factory()->create();
    $this->blog = Blog::factory()->for($this->owner)->create([
        'is_published' => true,
        'locale' => 'pl',
    ]);
    $this->post = Post::factory()->for($this->blog)->create();
    $this->url = "http://{$this->blog->slug}." . config('app.domain') . "/{$this->post->slug}";
});

it('tracks immediately for a new visitor without a cookie', function () {
    // First request - no visitor_id cookie, but cookie consent accepted
    $response = $this
        ->withUnencryptedCookie('cookie_consent', 'accepted')
        ->get($this->url);

    // Should push to queue immediately (fingerprint-based identification)
    Queue::assertPushed(StorePageView::class, 1);

    $cookie = $response->getCookie('visitor_id');
    expect($cookie)->not->toBeNull();
});

it('captures a UUID and timestamp with consented view jobs', function () {
    $this->withUnencryptedCookie('cookie_consent', 'accepted')->get($this->url);

    Queue::assertPushed(StorePageView::class, static function (StorePageView $job): bool {
        $property = new ReflectionProperty($job, 'data');
        $data = $property->getValue($job);

        return Str::isUuid($data['idempotency_key'])
            && $data['occurred_at'] instanceof DateTimeInterface;
    });
});

it('captures a UUID and timestamp with anonymous view jobs', function () {
    $this->get($this->url);

    Queue::assertPushed(StoreAnonymousView::class, static function (StoreAnonymousView $job): bool {
        $property = new ReflectionProperty($job, 'data');
        $data = $property->getValue($job);

        return Str::isUuid($data['idempotency_key'])
            && $data['occurred_at'] instanceof DateTimeInterface;
    });
});

it('tracks immediately if X-Visitor-Id header is present (verified by JS)', function () {
    $visitorId = (string) Str::uuid();

    $this
        ->withUnencryptedCookie('cookie_consent', 'accepted')
        ->withHeaders(['X-Visitor-Id' => $visitorId])
        ->get($this->url);

    // Should push immediately because header proves JS execution (LocalStorage)
    Queue::assertPushed(StorePageView::class, 1);
});

it('does not duplicate track if visit is within block period', function () {
    $visitorId = (string) Str::uuid();

    // First tracked visit
    $this
        ->withUnencryptedCookie('cookie_consent', 'accepted')
        ->withHeaders(['X-Visitor-Id' => $visitorId])
        ->get($this->url);

    Queue::assertPushed(StorePageView::class, 1);

    // Immediate second visit
    $this
        ->withUnencryptedCookie('cookie_consent', 'accepted')
        ->withCookie('visitor_id', $visitorId)
        ->withHeaders(['X-Visitor-Id' => $visitorId])
        ->get($this->url);

    // Should still be 1
    Queue::assertPushed(StorePageView::class, 1);
});

it('does not set visitor cookie when consent rejected, tracks with StoreAnonymousView', function () {
    // Simulate user rejecting cookies: no visitor_id, consent rejected
    $response = $this
        ->withUnencryptedCookie('cookie_consent', 'rejected')
        ->get($this->url);

    // Tracks anonymously via UA aggregation
    Queue::assertPushed(StoreAnonymousView::class, 1);
    Queue::assertNotPushed(StorePageView::class);

    $cookie = $response->getCookie('visitor_id');
    expect($cookie)->toBeNull();
});

it('tracks anonymously if no cookie consent', function () {
    $response = $this->get($this->url);

    Queue::assertPushed(StoreAnonymousView::class, 1);
    Queue::assertNotPushed(StorePageView::class);

    $cookie = $response->getCookie('visitor_id');
    expect($cookie)->toBeNull();
});

it('does not count deferred statistics requests as additional page views', function () {
    config(['app.asset_url' => 'https://assets.test']);

    $this->get($this->url)->assertOk();

    $this->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Partial-Component' => 'public/blog/Post',
        'X-Inertia-Partial-Data' => 'viewStats',
        'X-Inertia-Version' => hash('xxh128', config('app.asset_url')),
    ])->get($this->url)->assertOk();

    Queue::assertPushed(StoreAnonymousView::class, 1);
});

it('does not count deferred blog statistics requests as additional page views', function () {
    config(['app.asset_url' => 'https://assets.test']);
    $blogUrl = getBlogUrl($this->blog);

    $this->get($blogUrl)->assertOk();

    $this->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Partial-Component' => 'public/blog/Landing',
        'X-Inertia-Partial-Data' => 'viewStats',
        'X-Inertia-Version' => hash('xxh128', config('app.asset_url')),
    ])->get($blogUrl)->assertOk();

    Queue::assertPushed(StoreAnonymousView::class, 1);
});
