<?php

namespace App\Console\Commands;

use App\Jobs\CheckSourceReachabilityJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckSourceReachabilityCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sources:check-reachability 
                            {--force : Force check all sources regardless of last check time}
                            {--source= : Check only a specific source by ID or name}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check reachability of all active sources and update their status';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🚀 Starting source reachability check...');

        try {
            // Dispatch the job
            CheckSourceReachabilityJob::dispatch();
            
            $this->info('✅ Source reachability check job has been dispatched to the queue.');
            $this->info('📊 Check the logs for detailed results.');
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('❌ Failed to dispatch source reachability check job: ' . $e->getMessage());
            Log::error('Failed to dispatch CheckSourceReachabilityJob: ' . $e->getMessage());
            
            return Command::FAILURE;
        }
    }
}
