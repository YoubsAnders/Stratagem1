<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CleanupExpiredCacheLocks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cache:cleanup-locks {--force : Force cleanup without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up expired cache locks from the database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        try {
            // Get current timestamp
            $currentTime = time();
            
            // Count expired locks
            $expiredCount = DB::table('cache_locks')
                ->where('expiration', '<', $currentTime)
                ->count();
            
            if ($expiredCount === 0) {
                $this->info('No expired cache locks found.');
                Log::info('Cache lock cleanup: No expired locks found');
                return 0;
            }
            
            $this->info("Found {$expiredCount} expired cache locks.");
            Log::info("Cache lock cleanup: Found {$expiredCount} expired locks");
            
            // Ask for confirmation unless --force is used
            if (!$this->option('force') && !$this->confirm('Do you want to delete these expired locks?')) {
                $this->info('Operation cancelled.');
                Log::info('Cache lock cleanup: Operation cancelled by user');
                return 0;
            }
            
            // Delete expired locks
            $deletedCount = DB::table('cache_locks')
                ->where('expiration', '<', $currentTime)
                ->delete();
            
            $this->info("Successfully deleted {$deletedCount} expired cache locks.");
            Log::info("Cache lock cleanup: Successfully deleted {$deletedCount} expired locks");
            
            return 0;
            
        } catch (\Exception $e) {
            $errorMessage = 'Failed to cleanup cache locks: ' . $e->getMessage();
            $this->error($errorMessage);
            Log::error($errorMessage);
            return 1;
        }
    }
}
