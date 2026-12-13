<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('stats:prune-view-events')]
#[Description('Delete raw statistics view events outside the retention window')]
class PruneStatisticsViewEvents extends Command
{
    private const array EVENT_TABLES = [
        'page_view_events',
        'anonymous_view_events',
        'bot_view_events',
        'markdown_view_events',
    ];

    public function handle(): int
    {
        $retentionCutoff = now()->subMonths((int) config('stats.retention_months', 13));
        $batchSize = max(1, (int) config('stats.deletion_batch_size', 1000));
        $deletedEvents = 0;

        foreach (self::EVENT_TABLES as $tableName) {
            do {
                $eventIds = DB::table($tableName)
                    ->where('created_at', '<', $retentionCutoff)
                    ->orderBy('id')
                    ->limit($batchSize)
                    ->pluck('id');

                if ($eventIds->isEmpty()) {
                    break;
                }

                $deletedEvents += DB::table($tableName)
                    ->whereIn('id', $eventIds)
                    ->delete();
            } while (true);
        }

        $this->info("Deleted $deletedEvents expired statistics view events.");

        return self::SUCCESS;
    }
}
