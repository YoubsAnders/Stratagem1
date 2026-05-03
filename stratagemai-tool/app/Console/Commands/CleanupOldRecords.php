<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use App\Models\Keyword;
use App\Models\Competitor;
use Illuminate\Console\Command;
use App\Jobs\ProcessDataRetention;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CleanupOldRecords extends Command
{
    protected $signature = 'records:cleanup
                            {--dry-run : Show what would be deleted}
                            {--sync : Run deletions synchronously (no queue)}
                            {--chunk-size=1000 : Records per chunk}
                            {--sleep=1 : Seconds between chunks}';

    protected $description = 'Cleanup old records using hybrid approach';

    public function handle()
    {
        Log::info('Starting hybrid records cleanup', [
            'dry_run' => $this->option('dry-run'),
            'sync' => $this->option('sync')
        ]);

        $start = microtime(true);
        $processed = 0;

        // Process keywords
        Keyword::where('is_active', 1)
            ->where('data_retention_months', '>', 0)
            ->cursor()
            ->each(function ($keyword) use (&$processed) {
                $this->processMonitorable(
                    'App\Models\Keyword',
                    $keyword->id,
                    $keyword->data_retention_months
                );
                $processed++;
            });

        // Process competitors
        Competitor::where('is_active', 1)
            ->where('data_retention_months', '>', 0)
            ->cursor()
            ->each(function ($competitor) use (&$processed) {
                $this->processMonitorable(
                    'App\Models\Competitor',
                    $competitor->id,
                    $competitor->data_retention_months
                );
                $processed++;
            });

        // Orphaned records (always sync)
        $orphanCount = $this->cleanupOrphanedRecords();

        $duration = round(microtime(true) - $start, 2);

        $this->info("Completed processing {$processed} monitorables in {$duration}s");
        $this->info("Orphaned records deleted: {$orphanCount}");

        Log::info('Hybrid cleanup completed', [
            'duration' => $duration,
            'processed' => $processed,
            'orphans_deleted' => $orphanCount
        ]);

        return 0;
    }

    protected function processMonitorable($type, $id, $retentionMonths)
    {
        $cutoff = Carbon::now()->subMonths($retentionMonths)->toDateTimeString();

        if ($this->option('dry-run')) {
            $count = DB::table('captured_information')
                ->where('monitorable_type', $type)
                ->where('monitorable_id', $id)
                ->where('date_captured', '<', $cutoff)
                ->count();

            $this->info("[DRY RUN] {$type} #{$id}: Would delete {$count} records (older than {$cutoff})");
            return;
        }

        if ($this->option('sync')) {
            // Synchronous processing (small datasets)
            $this->deleteInChunks($type, $id, $cutoff);
        } else {
            // Async processing (dispatch to queue)
            ProcessDataRetention::dispatch($type, $id, $retentionMonths)
                ->onQueue('data-cleanup');
        }
    }

    protected function deleteInChunks($type, $id, $cutoff)
    {
        $chunkSize = $this->option('chunk-size');
        $sleepTime = $this->option('sleep');
        $totalDeleted = 0;

        do {
            $deleted = DB::transaction(function () use ($type, $id, $cutoff, $chunkSize) {
                return DB::table('captured_information')
                    ->where('monitorable_type', $type)
                    ->where('monitorable_id', $id)
                    ->where('date_captured', '<', $cutoff)
                    ->limit($chunkSize)
                    ->delete();
            });

            $totalDeleted += $deleted;

            if ($deleted > 0) {
                $this->info("Deleted {$deleted} records for {$type} #{$id} (Total: {$totalDeleted})");
                sleep($sleepTime);
            }
        } while ($deleted > 0);

        return $totalDeleted;
    }

    protected function cleanupOrphanedRecords()
    {
        if ($this->option('dry-run')) {
            $count = $this->getOrphanedRecordsQuery()->count();
            $this->info("[DRY RUN] Would delete {$count} orphaned records");
            return 0;
        }

        $chunkSize = $this->option('chunk-size');
        $sleepTime = $this->option('sleep');
        $totalDeleted = 0;

        do {
            $ids = $this->getOrphanedRecordsQuery()
                ->limit($chunkSize)
                ->pluck('id');

            $deleted = $ids->isNotEmpty()
                ? DB::table('captured_information')->whereIn('id', $ids)->delete()
                : 0;

            $totalDeleted += $deleted;

            if ($deleted > 0) {
                $this->info("Deleted {$deleted} orphaned records (Total: {$totalDeleted})");
                sleep($sleepTime);
            }
        } while ($ids->isNotEmpty());

        return $totalDeleted;
    }

    protected function getOrphanedRecordsQuery()
    {
        return DB::table('captured_information as ci')
            ->leftJoin('keywords as k', function ($join) {
                $join->on('ci.monitorable_id', '=', 'k.id')
                    ->where('ci.monitorable_type', '=', 'App\Models\Keyword');
            })
            ->leftJoin('competitors as c', function ($join) {
                $join->on('ci.monitorable_id', '=', 'c.id')
                    ->where('ci.monitorable_type', '=', 'App\Models\Competitor');
            })
            ->where(function ($query) {
                $query->where(function ($q) {
                    $q->where('ci.monitorable_type', 'App\Models\Keyword')
                        ->whereNull('k.id');
                })
                    ->orWhere(function ($q) {
                        $q->where('ci.monitorable_type', 'App\Models\Competitor')
                            ->whereNull('c.id');
                    });
            })
            ->select('ci.id');
    }
}
