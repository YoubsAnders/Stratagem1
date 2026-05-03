<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ProcessDataRetention implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // Job configuration
    public $tries = 3;
    public $maxExceptions = 2;
    public $timeout = 3600; // 1 hour
    public $backoff = [60, 300]; // Retry delays

    protected $monitorableType;
    protected $monitorableId;
    protected $retentionMonths;
    protected $chunkSize;
    protected $sleepTime;

    public function __construct(
        string $monitorableType,
        int $monitorableId,
        int $retentionMonths,
        int $chunkSize = 1000,
        int $sleepTime = 1
    ) {
        $this->monitorableType = $monitorableType;
        $this->monitorableId = $monitorableId;
        $this->retentionMonths = $retentionMonths;
        $this->chunkSize = $chunkSize;
        $this->sleepTime = $sleepTime;
    }

    public function handle()
    {
        $cutoff = Carbon::now()->subMonths($this->retentionMonths);
        $totalDeleted = 0;

        Log::info('Starting data retention job', [
            'type' => $this->monitorableType,
            'id' => $this->monitorableId,
            'cutoff' => $cutoff
        ]);

        do {
            $deleted = DB::transaction(function () use ($cutoff) {
                return DB::table('captured_information')
                    ->where('monitorable_type', $this->monitorableType)
                    ->where('monitorable_id', $this->monitorableId)
                    ->where('date_captured', '<', $cutoff)
                    ->limit($this->chunkSize)
                    ->delete();
            });

            $totalDeleted += $deleted;

            if ($deleted > 0) {
                Log::debug('Deleted chunk of records', [
                    'type' => $this->monitorableType,
                    'id' => $this->monitorableId,
                    'chunk' => $deleted,
                    'total' => $totalDeleted
                ]);

                if ($this->sleepTime > 0) {
                    sleep($this->sleepTime);
                }
            }
        } while ($deleted > 0);

        Log::info('Completed data retention job', [
            'type' => $this->monitorableType,
            'id' => $this->monitorableId,
            'total_deleted' => $totalDeleted,
            'retention_months' => $this->retentionMonths
        ]);
    }

    public function failed(\Throwable $exception)
    {
        Log::error('Data retention job failed', [
            'type' => $this->monitorableType,
            'id' => $this->monitorableId,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);
    }
}
