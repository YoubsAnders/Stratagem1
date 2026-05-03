<?php

namespace App\Console\Commands;

use App\Models\CapturedInformation;
use App\Models\Service;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PopulateCapturedInformationStats extends Command
{
    protected $signature = 'dashboard:populate-stats
                            {--date= : Specific date to process (YYYY-MM-DD). Defaults to yesterday.}
                            {--start-date= : Start date for range processing (YYYY-MM-DD). Requires --end-date.}
                            {--end-date= : End date for range processing (YYYY-MM-DD). Requires --start-date.}
                            {--service= : Specific service ID to process. Defaults to all services.}
                            {--force : Force recalculation even if stats exist.}';

    protected $description = 'Populate captured_information_daily_stats table for a date or date range.';

    public function handle()
    {
        $specificDate = $this->option('date');
        $startDateOption = $this->option('start-date');
        $endDateOption = $this->option('end-date');
        $serviceId = $this->option('service');
        $force = $this->option('force');

        $datesToProcess = [];

        if ($specificDate) {
            $datesToProcess[] = \Carbon\Carbon::parse($specificDate);
        } elseif ($startDateOption && $endDateOption) {
            $start = \Carbon\Carbon::parse($startDateOption);
            $end = \Carbon\Carbon::parse($endDateOption);
            if ($start->gt($end)) {
                $this->error("Start date must be before or equal to end date.");
                return Command::FAILURE;
            }
            // Create a list of dates
            $currentDate = $start->copy();
            while ($currentDate->lte($end)) {
                $datesToProcess[] = $currentDate->copy();
                $currentDate->addDay();
            }
        } else {
            // Default to yesterday
            $datesToProcess[] = \Carbon\Carbon::yesterday();
        }

        $this->info("Starting stats population for " . count($datesToProcess) . " date(s).");

        // Get the list of services to process
        $serviceQuery = Service::query();
        if ($serviceId) {
            $serviceQuery->where('id', $serviceId);
        }
        $services = $serviceQuery->get(['id']);

        $serviceIdsToProcess = $services->pluck('id')->toArray();
        if (!$serviceId) {
            $serviceIdsToProcess[] = null; // Add NULL for global stats
        }

        foreach ($datesToProcess as $targetDate) {
            $targetDateStr = $targetDate->toDateString();
            $this->info("Processing date: {$targetDateStr}");

            foreach ($serviceIdsToProcess as $currentServiceId) {
                $this->info("  - Service ID: " . ($currentServiceId ?? 'GLOBAL'));

                // Check if stats already exist (unless --force is used)
                if (!$force) {
                    $existingStat = DB::table('captured_information_daily_stats')
                        ->where('stat_date', $targetDateStr)
                        ->where('service_id', $currentServiceId)
                        ->exists();

                    if ($existingStat) {
                        $this->line("    - Stats already exist, skipping. Use --force to overwrite.");
                        continue; // Skip if exists and not forced
                    }
                }

                // Calculate the count for the specific date and service
                $query = CapturedInformation::whereDate('date_captured', $targetDateStr);
                if ($currentServiceId !== null) {
                    $query->where('service_id', $currentServiceId);
                }

                $count = $query->count();

                // Insert or update the stats table
                DB::table('captured_information_daily_stats')->updateOrInsert(
                    [
                        'service_id' => $currentServiceId,
                        'stat_date' => $targetDateStr,
                    ],
                    [
                        'total_count' => $count,
                        'updated_at' => now(),
                    ]
                );

                $this->info("    - Stats updated. Count: {$count}");
            }
        }

        $this->info('Stats population completed.');
        return Command::SUCCESS;
    }
}
