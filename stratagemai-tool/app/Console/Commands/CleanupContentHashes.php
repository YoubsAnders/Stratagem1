<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanupContentHashes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'duplicate:cleanup {--months=6 : Number of months old to clean up}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up old content hashes from the duplicate detection table';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $months = (int) $this->option('months');
        
        if ($months < 1 || $months > 24) {
            $this->error('Months must be between 1 and 24');
            return 1;
        }

        $cutoffDate = now()->subMonths($months);
        
        $this->info("🧹 Cleaning up content hashes...");
        $this->info("Cutoff date: {$cutoffDate->format('Y-m-d H:i:s')}");
        
        // Step 1: Clean up orphaned hashes (no corresponding captured data)
        $this->info("🔍 Checking for orphaned content hashes...");
        $orphanedCount = DB::table('content_hashes')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                      ->from('captured_information')
                      ->whereColumn('captured_information.content_hash', 'content_hashes.content_hash');
            })
            ->count();
        
        if ($orphanedCount > 0) {
            $this->warn("Found {$orphanedCount} orphaned content hashes.");
            if ($this->confirm('Do you want to delete orphaned hashes?')) {
                $deletedOrphaned = DB::table('content_hashes')
                    ->whereNotExists(function ($query) {
                        $query->select(DB::raw(1))
                              ->from('captured_information')
                              ->whereColumn('captured_information.content_hash', 'content_hashes.content_hash');
                    })
                    ->delete();
                
                $this->info("✅ Deleted {$deletedOrphaned} orphaned content hashes.");
            }
        } else {
            $this->info("✅ No orphaned content hashes found.");
        }
        
        // Step 2: Clean up old hashes
        $this->info("🔍 Checking for old content hashes...");
        $countToDelete = DB::table('content_hashes')
            ->where('created_at', '<', $cutoffDate)
            ->count();
        
        if ($countToDelete === 0) {
            $this->info('✅ No old content hashes found to clean up.');
        } else {
            $this->info("Found {$countToDelete} old records to delete.");
            
            if ($this->confirm('Do you want to proceed with old hash cleanup?')) {
                $deletedCount = DB::table('content_hashes')
                    ->where('created_at', '<', $cutoffDate)
                    ->delete();
                
                $this->info("✅ Successfully deleted {$deletedCount} old content hashes.");
            }
        }
        
        // Show final statistics
        $remainingCount = DB::table('content_hashes')->count();
        $capturedCount = DB::table('captured_information')->whereNotNull('content_hash')->count();
        
        $this->info("📊 Final Statistics:");
        $this->info("   Content hashes: {$remainingCount}");
        $this->info("   Captured data with hashes: {$capturedCount}");
        
        if ($remainingCount !== $capturedCount) {
            $this->warn("⚠️  Hash count ({$remainingCount}) doesn't match captured data count ({$capturedCount})");
        } else {
            $this->info("✅ Hash count matches captured data count - all good!");
        }
        
        return 0;
    }
}
