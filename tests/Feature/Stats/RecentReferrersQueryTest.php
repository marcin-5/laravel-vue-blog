<?php

declare(strict_types=1);

use App\Models\RecentReferrer;
use App\Queries\Stats\RecentReferrersQuery;

it('returns at most twenty recent origins and timestamps in newest-first order', function () {
    $baseTime = now()->startOfSecond();

    foreach (range(1, 23) as $visitNumber) {
        RecentReferrer::factory()->create([
            'origin' => "https://source-{$visitNumber}.example",
            'visited_at' => $baseTime->copy()->addSeconds($visitNumber),
        ]);
    }

    $recentReferrers = app(RecentReferrersQuery::class)->handle();

    expect($recentReferrers)->toHaveCount(20);
    expect($recentReferrers->pluck('origin')->all())->toBe(
        array_map(
            fn(int $visitNumber): string => "https://source-{$visitNumber}.example",
            range(23, 4),
        ),
    );
    expect(array_keys($recentReferrers->first()))->toBe(['origin', 'visited_at']);
    expect($recentReferrers->first()['visited_at'])->toBe($baseTime->copy()->addSeconds(23)->toISOString());
});
