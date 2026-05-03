<?php

namespace App\Console\Commands;

use App\Models\Keyword;
use App\Models\Competitor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ResetCrawlStatusCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'crawler:reset-status 
                            {--minutes=5 : Minutes before next crawl time to reset status}
                            {--stuck-hours=2 : Hours threshold for stuck in-progress items}
                            {--dry-run : Show what would be reset without making changes}
                            {--force : Force reset disabled items (ignores cooldown)}
                            {--all : Reset ALL items regardless of status}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset crawl status back to pending before next scheduled crawl time';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $minutesBefore = (int) $this->option('minutes');
        $stuckHours = (int) $this->option('stuck-hours');
        $dryRun = $this->option('dry-run');
        $force = $this->option('force');
        $all = $this->option('all');
        
        $this->info("🔄 Reset Crawl Status Command");
        $this->info("Minutes before next crawl: {$minutesBefore}");
        $this->info("Stuck threshold (hours): {$stuckHours}");
        $this->info("Dry run: " . ($dryRun ? 'Yes' : 'No'));
        $this->info("Force reset disabled: " . ($force ? 'Yes' : 'No'));
        $this->info("Reset ALL items: " . ($all ? 'Yes' : 'No'));
        $this->newLine();

        if ($all) {
            // Reset ALL items regardless of status
            $this->resetAllItems($dryRun);
        } else {
            $resetTime = Carbon::now()->addMinutes($minutesBefore);
            
            // Reset completed items
            $this->resetCompletedItems($resetTime, $dryRun);
            
            // Reset failed items
            $this->resetFailedItems($dryRun);
            
            // Reset in-progress items (stuck crawls)
            $this->resetInProgressItems($stuckHours, $dryRun);
            
            // Reset disabled items (with cooldown)
            $this->resetDisabledItems($force, $dryRun);
        }
        
        $this->newLine();
        $this->info("✅ Command completed successfully!");
    }

    /**
     * Reset completed items that are due for next crawl
     */
    private function resetCompletedItems(Carbon $resetTime, bool $dryRun): void
    {
        $this->info("📋 Processing completed items...");
        
        $keywords = Keyword::where('crawl_status', 'completed')
            ->where(function ($query) use ($resetTime) {
                $query->whereNull('next_crawl_at')
                      ->orWhere('next_crawl_at', '<=', $resetTime);
            })
            ->where('is_active', true)
            ->get();
            
        $competitors = Competitor::where('crawl_status', 'completed')
            ->where(function ($query) use ($resetTime) {
                $query->whereNull('next_crawl_at')
                      ->orWhere('next_crawl_at', '<=', $resetTime);
            })
            ->where('is_active', true)
            ->get();

        $totalItems = $keywords->count() + $competitors->count();
        
        if ($totalItems === 0) {
            $this->line("  No completed items due for reset.");
            return;
        }

        $this->line("  Found {$keywords->count()} completed keywords");
        $this->line("  Found {$competitors->count()} completed competitors");
        
        if ($dryRun) {
            $this->line("  [DRY RUN] Would reset {$totalItems} completed items");
            return;
        }

        // Reset keywords
        if ($keywords->count() > 0) {
            $keywordIds = $keywords->pluck('id')->toArray();
            Keyword::whereIn('id', $keywordIds)->update([
                'crawl_status' => 'pending',
                'updated_at' => now()
            ]);
            $this->line("  ✅ Reset {$keywords->count()} keywords to pending");
        }

        // Reset competitors
        if ($competitors->count() > 0) {
            $competitorIds = $competitors->pluck('id')->toArray();
            Competitor::whereIn('id', $competitorIds)->update([
                'crawl_status' => 'pending',
                'updated_at' => now()
            ]);
            $this->line("  ✅ Reset {$competitors->count()} competitors to pending");
        }
    }

    /**
     * Reset failed items (with retry logic)
     */
    private function resetFailedItems(bool $dryRun): void
    {
        $this->info("❌ Processing failed items...");
        
        // Get failure threshold from config
        $failureThreshold = DB::table('continuous_crawler_config')
            ->where('key', 'failure_threshold')
            ->value('value') ?? 3;
            
        $retryDelayHours = DB::table('continuous_crawler_config')
            ->where('key', 'retry_delay_minutes')
            ->value('value') ?? 60; // Default 1 hour

        $keywords = Keyword::where('crawl_status', 'failed')
            ->where('consecutive_failures', '<', $failureThreshold)
            ->where('is_active', true)
            ->where(function ($query) use ($retryDelayHours) {
                $query->whereNull('last_crawled_at')
                      ->orWhere('last_crawled_at', '<=', Carbon::now()->subMinutes($retryDelayHours));
            })
            ->get();
            
        $competitors = Competitor::where('crawl_status', 'failed')
            ->where('consecutive_failures', '<', $failureThreshold)
            ->where('is_active', true)
            ->where(function ($query) use ($retryDelayHours) {
                $query->whereNull('last_crawled_at')
                      ->orWhere('last_crawled_at', '<=', Carbon::now()->subMinutes($retryDelayHours));
            })
            ->get();

        $totalItems = $keywords->count() + $competitors->count();
        
        if ($totalItems === 0) {
            $this->line("  No failed items ready for retry.");
            return;
        }

        $this->line("  Found {$keywords->count()} failed keywords ready for retry");
        $this->line("  Found {$competitors->count()} failed competitors ready for retry");
        
        if ($dryRun) {
            $this->line("  [DRY RUN] Would reset {$totalItems} failed items");
            return;
        }

        // Reset keywords
        if ($keywords->count() > 0) {
            $keywordIds = $keywords->pluck('id')->toArray();
            Keyword::whereIn('id', $keywordIds)->update([
                'crawl_status' => 'pending',
                'updated_at' => now()
            ]);
            $this->line("  ✅ Reset {$keywords->count()} keywords to pending");
        }

        // Reset competitors
        if ($competitors->count() > 0) {
            $competitorIds = $competitors->pluck('id')->toArray();
            Competitor::whereIn('id', $competitorIds)->update([
                'crawl_status' => 'pending',
                'updated_at' => now()
            ]);
            $this->line("  ✅ Reset {$competitors->count()} competitors to pending");
        }
    }

    /**
     * Reset in-progress items that might be stuck
     */
    private function resetInProgressItems(int $stuckHours, bool $dryRun): void
    {
        $this->info("🔄 Processing in-progress items...");
        
        // Consider items stuck if they've been in-progress for more than specified hours
        $stuckThreshold = Carbon::now()->subHours($stuckHours);
        
        $keywords = Keyword::where('crawl_status', 'in_progress')
            ->where('is_active', true)
            ->where('updated_at', '<=', $stuckThreshold)
            ->get();
            
        $competitors = Competitor::where('crawl_status', 'in_progress')
            ->where('is_active', true)
            ->where('updated_at', '<=', $stuckThreshold)
            ->get();

        $totalItems = $keywords->count() + $competitors->count();
        
        if ($totalItems === 0) {
            $this->line("  No stuck in-progress items found.");
            return;
        }

        $this->line("  Found {$keywords->count()} stuck keywords (in-progress > {$stuckHours}h)");
        $this->line("  Found {$competitors->count()} stuck competitors (in-progress > {$stuckHours}h)");
        
        if ($dryRun) {
            $this->line("  [DRY RUN] Would reset {$totalItems} stuck in-progress items");
            return;
        }

        // Reset keywords
        if ($keywords->count() > 0) {
            $keywordIds = $keywords->pluck('id')->toArray();
            Keyword::whereIn('id', $keywordIds)->update([
                'crawl_status' => 'pending',
                'updated_at' => now()
            ]);
            $this->line("  ✅ Reset {$keywords->count()} stuck keywords to pending");
        }

        // Reset competitors
        if ($competitors->count() > 0) {
            $competitorIds = $competitors->pluck('id')->toArray();
            Competitor::whereIn('id', $competitorIds)->update([
                'crawl_status' => 'pending',
                'updated_at' => now()
            ]);
            $this->line("  ✅ Reset {$competitors->count()} stuck competitors to pending");
        }
    }

    /**
     * Reset disabled items (with cooldown period)
     */
    private function resetDisabledItems(bool $force, bool $dryRun): void
    {
        $this->info("🚫 Processing disabled items...");
        
        // Cooldown period for disabled items (24 hours by default)
        $cooldownHours = 24;
        
        if ($force) {
            $this->line("  Force mode enabled - ignoring cooldown period");
            $keywords = Keyword::where('crawl_status', 'disabled')
                ->where('is_active', true)
                ->get();
            $competitors = Competitor::where('crawl_status', 'disabled')
                ->where('is_active', true)
                ->get();
        } else {
            $keywords = Keyword::where('crawl_status', 'disabled')
                ->where('is_active', true)
                ->where('updated_at', '<=', Carbon::now()->subHours($cooldownHours))
                ->get();
            $competitors = Competitor::where('crawl_status', 'disabled')
                ->where('is_active', true)
                ->where('updated_at', '<=', Carbon::now()->subHours($cooldownHours))
                ->get();
        }

        $totalItems = $keywords->count() + $competitors->count();
        
        if ($totalItems === 0) {
            $this->line("  No disabled items ready for reset.");
            return;
        }

        $this->line("  Found {$keywords->count()} disabled keywords");
        $this->line("  Found {$competitors->count()} disabled competitors");
        
        if ($dryRun) {
            $this->line("  [DRY RUN] Would reset {$totalItems} disabled items");
            return;
        }

        // Reset keywords
        if ($keywords->count() > 0) {
            $keywordIds = $keywords->pluck('id')->toArray();
            Keyword::whereIn('id', $keywordIds)->update([
                'crawl_status' => 'pending',
                'consecutive_failures' => 0, // Reset failure count
                'updated_at' => now()
            ]);
            $this->line("  ✅ Reset {$keywords->count()} keywords to pending (failures reset)");
        }

        // Reset competitors
        if ($competitors->count() > 0) {
            $competitorIds = $competitors->pluck('id')->toArray();
            Competitor::whereIn('id', $competitorIds)->update([
                'crawl_status' => 'pending',
                'consecutive_failures' => 0, // Reset failure count
                'updated_at' => now()
            ]);
            $this->line("  ✅ Reset {$competitors->count()} competitors to pending (failures reset)");
        }
    }

    /**
     * Reset ALL items regardless of status
     */
    private function resetAllItems(bool $dryRun): void
    {
        $this->info("🌍 Processing ALL items (--all flag)...");
        
        // Get all active keywords and competitors regardless of status
        $keywords = Keyword::where('is_active', true)->get();
        $competitors = Competitor::where('is_active', true)->get();
        
        $totalItems = $keywords->count() + $competitors->count();
        
        if ($totalItems === 0) {
            $this->line("  No active items found.");
            return;
        }

        $this->line("  Found {$keywords->count()} active keywords");
        $this->line("  Found {$competitors->count()} active competitors");
        
        // Show status breakdown
        $keywordStatuses = $keywords->groupBy('crawl_status');
        $competitorStatuses = $competitors->groupBy('crawl_status');
        
        $this->line("  Keyword status breakdown:");
        foreach ($keywordStatuses as $status => $items) {
            $this->line("    {$status}: {$items->count()}");
        }
        
        $this->line("  Competitor status breakdown:");
        foreach ($competitorStatuses as $status => $items) {
            $this->line("    {$status}: {$items->count()}");
        }
        
        if ($dryRun) {
            $this->line("  [DRY RUN] Would reset ALL {$totalItems} active items to pending");
            return;
        }

        // Confirm before proceeding with --all
        if (!$this->confirm("Are you sure you want to reset ALL {$totalItems} active items to pending status?")) {
            $this->line("  Operation cancelled by user.");
            return;
        }

        // Reset all keywords
        if ($keywords->count() > 0) {
            $keywordIds = $keywords->pluck('id')->toArray();
            Keyword::whereIn('id', $keywordIds)->update([
                'crawl_status' => 'pending',
                'consecutive_failures' => 0, // Reset failure count
                'updated_at' => now()
            ]);
            $this->line("  ✅ Reset ALL {$keywords->count()} keywords to pending (failures reset)");
        }

        // Reset all competitors
        if ($competitors->count() > 0) {
            $competitorIds = $competitors->pluck('id')->toArray();
            Competitor::whereIn('id', $competitorIds)->update([
                'crawl_status' => 'pending',
                'consecutive_failures' => 0, // Reset failure count
                'updated_at' => now()
            ]);
            $this->line("  ✅ Reset ALL {$competitors->count()} competitors to pending (failures reset)");
        }
        
        $this->line("  🎯 Total items reset: {$totalItems}");
    }
}
