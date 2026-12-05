<?php

declare(strict_types=1);

namespace App\Queries\Stats;

use App\Models\RecentReferrer;
use Illuminate\Support\Collection;

class RecentReferrersQuery
{
    /**
     * @return Collection<int, array{origin: ?string, visited_at: string}>
     */
    public function handle(): Collection
    {
        return RecentReferrer::query()
            ->select(['id', 'origin', 'visited_at'])
            ->orderByDesc('visited_at')
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(static fn(RecentReferrer $recentReferrer): array => [
                'origin' => $recentReferrer->origin,
                'visited_at' => $recentReferrer->visited_at->toISOString(),
            ]);
    }
}
