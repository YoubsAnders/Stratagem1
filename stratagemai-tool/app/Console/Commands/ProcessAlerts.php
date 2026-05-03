<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\CapturedInformation;
use App\Services\AlertConditionChecker;

class ProcessAlerts extends Command
{
    protected $signature = 'alerts:process 
        {--limit=100 : Maximum number of unprocessed items to check}';

    protected $description = 'Process captured information for alert conditions';

    public function handle(AlertConditionChecker $checker)
    {
        // 1. Fetch unprocessed items with their related monitorable
        $items = CapturedInformation::with('monitorable')
            ->where('is_processed', false)
            ->limit($this->option('limit'))
            ->get();

        $this->info("Processing {$items->count()} items for alerts...");
        $triggeredCount = 0;

        // 2. Process each item
        foreach ($items as $item) {
            // 3. Check against all alert conditions
            $triggeredAlerts = $checker->checkConditions($item);

            if (!empty($triggeredAlerts)) {
                $triggeredCount += count($triggeredAlerts);
                $this->dispatchAlerts($item, $triggeredAlerts);
            }

            // 4. Mark as processed regardless of alerts
            $item->update(['is_processed' => true]);
        }

        // 5. Output results
        $this->info("Completed processing. Triggered alerts for {$triggeredCount} items.");
    }

    protected function dispatchAlerts(CapturedInformation $item, array $alertIds): void
    {
        foreach ($alertIds as $alertId) {
            dispatch(new SendAlertNotification($item, $alertId))
                ->onQueue('alerts'); // Dedicated queue for better control
        }
    }
}