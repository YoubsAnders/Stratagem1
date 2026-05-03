<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\CapturedInformation;
use Carbon\Carbon;

class FixTimezoneRecords extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:timezone-records {--dry-run : Show what would be changed without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix timezone issues in captured data records by converting WAT timestamps to UTC';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Fixing timezone issues in captured data records...');
        
        $isDryRun = $this->option('dry-run');
        if ($isDryRun) {
            $this->warn('DRY RUN MODE - No changes will be made');
        }

        // Get all records that might have timezone issues (recent records)
        $records = CapturedInformation::where('date_captured', '>', now()->subDays(7))->get();

        $this->info("Found {$records->count()} recent records to check...");

        $fixed = 0;
        $checked = 0;
        
        foreach ($records as $record) {
            $checked++;
            $originalDate = $record->date_captured;
            
            // If the date appears to be in the future, 
            // it's likely in WAT timezone and needs to be converted to UTC
            if ($originalDate->isFuture()) {
                // Convert from WAT (UTC+1) to UTC by subtracting 1 hour
                $correctedDate = $originalDate->subHour();
                
                if ($isDryRun) {
                    $this->line("Would fix record ID {$record->id}: {$originalDate} -> {$correctedDate}");
                } else {
                    $record->update(['date_captured' => $correctedDate]);
                    $this->line("Fixed record ID {$record->id}: {$originalDate} -> {$correctedDate}");
                }
                
                $fixed++;
            }
        }

        if ($isDryRun) {
            $this->info("Would fix {$fixed} records out of {$checked} checked.");
        } else {
            $this->info("Fixed {$fixed} records out of {$checked} checked.");
        }
        
        $this->info('Done!');
    }
}
