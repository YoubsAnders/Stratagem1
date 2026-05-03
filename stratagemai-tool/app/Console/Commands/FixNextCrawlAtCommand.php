<?php

namespace App\Console\Commands;

use App\Models\Keyword;
use App\Models\Competitor;
use Illuminate\Console\Command;

class FixNextCrawlAtCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'crawler:fix-next-crawl-at 
                            {--dry-run : Show what would be fixed without making changes}
                            {--force : Force fix all records regardless of status}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix null next_crawl_at values for keywords and competitors';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');
        $force = $this->option('force');
        
        $this->info("🔧 Fix Next Crawl At Command");
        $this->info("Dry run: " . ($dryRun ? 'Yes' : 'No'));
        $this->info("Force fix: " . ($force ? 'Yes' : 'No'));
        $this->newLine();

        // Fix keywords
        $this->fixKeywords($dryRun, $force);
        
        // Fix competitors
        $this->fixCompetitors($dryRun, $force);
        
        $this->newLine();
        $this->info("✅ Command completed successfully!");
    }

    /**
     * Fix keywords with null next_crawl_at
     */
    private function fixKeywords(bool $dryRun, bool $force): void
    {
        $this->info("📋 Processing keywords...");
        
        $query = Keyword::whereNull('next_crawl_at');
        
        if (!$force) {
            // Only fix active keywords or those with pending status
            $query->where(function ($q) {
                $q->where('is_active', true)
                  ->orWhere('crawl_status', 'pending');
            });
        }
        
        $keywords = $query->get();
        
        if ($keywords->count() === 0) {
            $this->line("  No keywords need fixing.");
            return;
        }

        $this->line("  Found {$keywords->count()} keywords with null next_crawl_at");
        
        if ($dryRun) {
            $this->line("  [DRY RUN] Would fix {$keywords->count()} keywords");
            foreach ($keywords as $keyword) {
                $nextCrawlAt = $keyword->getNextCrawlTime();
                $this->line("    - {$keyword->phrase}: {$nextCrawlAt}");
            }
            return;
        }

        $fixedCount = 0;
        foreach ($keywords as $keyword) {
            try {
                $nextCrawlAt = $keyword->getNextCrawlTime();
                $keyword->update(['next_crawl_at' => $nextCrawlAt]);
                $fixedCount++;
            } catch (\Exception $e) {
                $this->error("  Failed to fix keyword {$keyword->phrase}: {$e->getMessage()}");
            }
        }
        
        $this->line("  ✅ Fixed {$fixedCount} keywords");
    }

    /**
     * Fix competitors with null next_crawl_at
     */
    private function fixCompetitors(bool $dryRun, bool $force): void
    {
        $this->info("🏢 Processing competitors...");
        
        $query = Competitor::whereNull('next_crawl_at');
        
        if (!$force) {
            // Only fix active competitors or those with pending status
            $query->where(function ($q) {
                $q->where('is_active', true)
                  ->orWhere('crawl_status', 'pending');
            });
        }
        
        $competitors = $query->get();
        
        if ($competitors->count() === 0) {
            $this->line("  No competitors need fixing.");
            return;
        }

        $this->line("  Found {$competitors->count()} competitors with null next_crawl_at");
        
        if ($dryRun) {
            $this->line("  [DRY RUN] Would fix {$competitors->count()} competitors");
            foreach ($competitors as $competitor) {
                $nextCrawlAt = $competitor->getNextCrawlTime();
                $this->line("    - {$competitor->name}: {$nextCrawlAt}");
            }
            return;
        }

        $fixedCount = 0;
        foreach ($competitors as $competitor) {
            try {
                $nextCrawlAt = $competitor->getNextCrawlTime();
                $competitor->update(['next_crawl_at' => $nextCrawlAt]);
                $fixedCount++;
            } catch (\Exception $e) {
                $this->error("  Failed to fix competitor {$competitor->name}: {$e->getMessage()}");
            }
        }
        
        $this->line("  ✅ Fixed {$fixedCount} competitors");
    }
}
