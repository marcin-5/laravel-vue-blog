<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\RecentReferrerFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

class RecentReferrer extends Model
{
    private const MAX_RECORDS = 20;

    /** @use HasFactory<RecentReferrerFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'origin',
        'visited_at',
    ];

    /**
     * Save an origin and keep the table bounded to the newest records.
     * @throws Throwable
     */
    public static function storeWithinLimit(?string $origin, DateTimeInterface|string $visitedAt): void
    {
        DB::transaction(static function () use ($origin, $visitedAt): void {
            if (DB::connection()->getDriverName() === 'pgsql') {
                self::lockPostgresWriters();
            }

            self::query()->create([
                'origin' => $origin,
                'visited_at' => $visitedAt,
            ]);

            self::query()
                ->whereNotIn(
                    'id',
                    self::query()
                        ->select('id')
                        ->orderByDesc('visited_at')
                        ->orderByDesc('id')
                        ->limit(self::MAX_RECORDS),
                )
                ->delete();
        });
    }

    private static function lockPostgresWriters(): void
    {
        DB::select('SELECT pg_advisory_xact_lock(?, ?)', [257398271, 1]);
    }

    protected function casts(): array
    {
        return [
            'visited_at' => 'datetime',
        ];
    }
}
