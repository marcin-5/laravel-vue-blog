<?php

declare(strict_types=1);

use App\Jobs\StoreAnonymousView;
use App\Jobs\StoreBotView;
use App\Jobs\StorePageView;
use App\Models\AnonymousView;
use App\Models\Blog;
use App\Models\PageView;
use App\Models\Post;
use App\Models\RecentReferrer;
use App\Models\User;
use App\Services\Stats\UniqueViewerKeyBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

it('dispatches only the normalized origin and visit time for consented views', function () {
    Queue::fake();
    Cache::flush();
    $url = createRecentReferrerTestPage();

    $this
        ->withUnencryptedCookie('cookie_consent', 'accepted')
        ->withHeaders(['Referer' => 'https://Sources.Example:8443/articles/42?token=private#section'])
        ->get($url)
        ->assertOk();

    Queue::assertPushed(
        StorePageView::class,
        static function (StorePageView $job): bool {
            $data = new ReflectionProperty($job, 'data')->getValue($job);

            return $data['referrer_origin'] === 'https://sources.example:8443'
                && $data['visited_at'] instanceof DateTimeInterface
                && !str_contains(json_encode($data, JSON_THROW_ON_ERROR), '/articles/42')
                && !str_contains(json_encode($data, JSON_THROW_ON_ERROR), 'private')
                && !str_contains(json_encode($data, JSON_THROW_ON_ERROR), '#section');
        },
    );
});

it('dispatches an empty origin when the referer is missing', function () {
    Queue::fake();
    Cache::flush();
    $url = createRecentReferrerTestPage();

    $this
        ->withUnencryptedCookie('cookie_consent', 'accepted')
        ->get($url)
        ->assertOk();

    Queue::assertPushed(StorePageView::class, static function (StorePageView $job): bool {
        $data = (new ReflectionProperty($job, 'data'))->getValue($job);

        return $data['referrer_origin'] === null && $data['visited_at'] instanceof DateTimeInterface;
    });
});

it('dispatches an empty origin when the referer is invalid', function () {
    Queue::fake();
    Cache::flush();
    $url = createRecentReferrerTestPage();

    $this
        ->withUnencryptedCookie('cookie_consent', 'accepted')
        ->withHeaders(['Referer' => 'not-a-url'])
        ->get($url)
        ->assertOk();

    Queue::assertPushed(StorePageView::class, static function (StorePageView $job): bool {
        $data = (new ReflectionProperty($job, 'data'))->getValue($job);

        return $data['referrer_origin'] === null && $data['visited_at'] instanceof DateTimeInterface;
    });
});

it('dispatches an empty origin when the referer uses an unsupported scheme', function () {
    Queue::fake();
    Cache::flush();
    $url = createRecentReferrerTestPage();

    $this
        ->withUnencryptedCookie('cookie_consent', 'accepted')
        ->withHeaders(['Referer' => 'ftp://sources.example/files'])
        ->get($url)
        ->assertOk();

    Queue::assertPushed(StorePageView::class, static function (StorePageView $job): bool {
        $data = new ReflectionProperty($job, 'data')->getValue($job);

        return $data['referrer_origin'] === null;
    });
});

it('does not queue recent referrer writes for bot visits', function () {
    Queue::fake();
    $url = createRecentReferrerTestPage();

    $this->withHeaders([
        'Referer' => 'https://sources.example/article',
        'User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
    ])->get($url)->assertOk();

    Queue::assertPushed(StoreBotView::class);
    Queue::assertNotPushed(StorePageView::class);
    Queue::assertNotPushed(StoreAnonymousView::class);
});

it('stores recent referrers from both view jobs', function () {
    $user = User::factory()->create();
    $blog = Blog::factory()->for($user)->create();

    if (class_exists(Redis::class)) {
        $redisCache = Mockery::mock();
        $redisCache->shouldReceive('increment')->once();
        Cache::shouldReceive('store')->once()->with('redis')->andReturn($redisCache);
    }

    new StorePageView([
        'user_id' => $user->id,
        'viewable_type' => $blog->getMorphClass(),
        'viewable_id' => $blog->id,
        'referrer_origin' => 'https://search.example',
        'visited_at' => '2025-01-02 03:04:05',
    ])->handle(app(UniqueViewerKeyBuilder::class));

    new StoreAnonymousView([
        'user_agent' => 'Mozilla/5.0',
        'viewable_type' => $blog->getMorphClass(),
        'viewable_id' => $blog->id,
        'referrer_origin' => null,
        'visited_at' => '2025-01-03 04:05:06',
    ])->handle();

    expect(
        RecentReferrer::query()->orderBy('visited_at')->get()->map(fn(RecentReferrer $referrer) => [
            $referrer->origin,
            $referrer->visited_at->format('Y-m-d H:i:s'),
        ])->all(),
    )
        ->toBe([
            ['https://search.example', '2025-01-02 03:04:05'],
            [null, '2025-01-03 04:05:06'],
        ])
        ->and(PageView::query()->count())->toBe(1)
        ->and(AnonymousView::query()->value('hits'))->toBe(1);
});

it(
    'keeps only the twenty most recent referrers',
    function () {
        $blog = Blog::factory()->for(User::factory())->create();
        $baseTime = now()->startOfSecond();

        foreach (range(1, 23) as $visitNumber) {
            new StoreAnonymousView([
                'user_agent' => 'Mozilla/5.0',
                'viewable_type' => $blog->getMorphClass(),
                'viewable_id' => $blog->id,
                'referrer_origin' => "https://source-$visitNumber.example",
                'visited_at' => $baseTime->copy()->addSeconds($visitNumber),
            ])->handle();
        }

        $recentReferrers = RecentReferrer::query()
            ->orderByDesc('visited_at')
            ->orderByDesc('id')
            ->get();

        expect($recentReferrers)
            ->toHaveCount(20)
            ->and($recentReferrers->first()->origin)->toBe('https://source-23.example')
            ->and($recentReferrers->last()->origin)->toBe('https://source-4.example');
    },
);

function createRecentReferrerTestPage(): string
{
    $owner = User::factory()->create();
    $blog = Blog::factory()->for($owner)->create([
        'is_published' => true,
        'locale' => 'pl',
    ]);
    $post = Post::factory()->for($blog)->create([
        'published_at' => now()->subMinute(),
        'visibility' => 'public',
    ]);

    return "http://$blog->slug." . config('app.domain') . "/$post->slug";
}
