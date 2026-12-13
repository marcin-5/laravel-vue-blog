<?php

namespace App\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

#[Signature('stats:initialize-metadata')]
#[Description('Initialize the statistics coverage date from STATS_COMPLETE_FROM once')]
class InitializeStatisticsMetadata extends Command
{
    /**
     * @throws Throwable
     */
    public function handle(): int
    {
        $configuredCompleteFrom = config('stats.complete_from');

        if (!is_string($configuredCompleteFrom) || trim($configuredCompleteFrom) === '') {
            $this->error('Set STATS_COMPLETE_FROM to the actual start of complete statistics collection.');

            return self::FAILURE;
        }

        try {
            $completeFrom = CarbonImmutable::parse($configuredCompleteFrom)->toDateTimeString();
        } catch (Throwable) {
            $this->error('STATS_COMPLETE_FROM must be a valid date and time.');

            return self::FAILURE;
        }

        $initialized = DB::transaction(static function () use ($completeFrom): bool {
            $now = now();

            DB::table('statistics_metadata')->insertOrIgnore([
                'id' => 1,
                'complete_from' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $metadata = DB::table('statistics_metadata')
                ->where('id', 1)
                ->lockForUpdate()
                ->first();

            if ($metadata->complete_from !== null) {
                return false;
            }

            DB::table('statistics_metadata')
                ->where('id', 1)
                ->whereNull('complete_from')
                ->update([
                    'complete_from' => $completeFrom,
                    'updated_at' => now(),
                ]);

            return true;
        });

        if ($initialized) {
            $this->info("Statistics coverage starts at $completeFrom.");
        } else {
            $this->info('Statistics coverage date was already initialized and was not changed.');
        }

        return self::SUCCESS;
    }
}
