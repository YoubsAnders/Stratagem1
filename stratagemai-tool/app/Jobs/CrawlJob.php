<?php

namespace App\Jobs;

use App\Models\Keyword;
use App\Models\Competitor;
use App\Services\CrawlJobService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class CrawlJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $timeout = 3600; // 1 hour timeout
    public $maxExceptions = 1;

    protected array $keywords;
    protected array $competitors;
    protected string $jobId;

    /**
     * Create a new job instance.
     */
    public function __construct(array $keywords = [], array $competitors = [])
    {
        $this->keywords = $keywords;
        $this->competitors = $competitors;
        $this->jobId = uniqid('crawl_', true);
        
        // Initialize job data
        $this->updateJobStatus('pending');
        $this->addJobKey();
    }

    /**
     * Execute the job.
     */
    public function handle(CrawlJobService $crawlService): void
    {
        try {
            Log::info("Starting crawl job {$this->jobId}", [
                'keywords_count' => count($this->keywords),
                'competitors_count' => count($this->competitors)
            ]);

            // Update job status to running
            $this->updateJobStatus('running');

            // Start the actual crawl via Python API
            $result = $crawlService->startBatchCrawl($this->keywords, $this->competitors);

            if ($result['status'] === 'success') {
                $pythonJobId = $result['job_id'];
                
                // Store the Python job ID for tracking
                Cache::put("crawl_job_{$this->jobId}_python_id", $pythonJobId, 86400); // 24 hours
                
                Log::info("Crawl job {$this->jobId} started successfully", [
                    'python_job_id' => $pythonJobId
                ]);

                // Update job status to completed
                $this->updateJobStatus('completed', [
                    'python_job_id' => $pythonJobId,
                    'started_at' => now(),
                    'completed_at' => now()
                ]);
            } else {
                throw new \Exception($result['message'] ?? 'Failed to start crawl');
            }

        } catch (\Exception $e) {
            Log::error("Crawl job {$this->jobId} failed", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            $this->updateJobStatus('failed', [
                'error_message' => $e->getMessage(),
                'failed_at' => now()
            ]);

            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("Crawl job {$this->jobId} failed permanently", [
            'error' => $exception->getMessage()
        ]);

        $this->updateJobStatus('failed', [
            'error_message' => $exception->getMessage(),
            'failed_at' => now()
        ]);
    }

    /**
     * Update job status in cache
     */
    protected function updateJobStatus(string $status, array $additionalData = []): void
    {
        $jobData = [
            'job_id' => $this->jobId,
            'status' => $status,
            'keywords' => $this->keywords,
            'competitors' => $this->competitors,
            'created_at' => now()->toISOString(),
            'updated_at' => now()->toISOString(),
            ...$additionalData
        ];

        Cache::put("crawl_job_{$this->jobId}", $jobData, 86400); // 24 hours
    }

    /**
     * Get the job ID
     */
    public function getJobId(): string
    {
        return $this->jobId;
    }

    /**
     * Get job data from cache
     */
    public static function getJobData(string $jobId): ?array
    {
        return Cache::get("crawl_job_{$jobId}");
    }

    /**
     * Get all crawl jobs
     */
    public static function getAllJobs(): array
    {
        $jobs = [];
        $keys = Cache::get('crawl_job_keys', []);
        
        foreach ($keys as $key) {
            $jobData = Cache::get($key);
            if ($jobData) {
                $jobs[] = $jobData;
            }
        }

        // Sort by creation time (newest first)
        usort($jobs, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });

        return $jobs;
    }

    /**
     * Add job key to tracking list
     */
    protected function addJobKey(): void
    {
        $keys = Cache::get('crawl_job_keys', []);
        $key = "crawl_job_{$this->jobId}";
        
        if (!in_array($key, $keys)) {
            $keys[] = $key;
            Cache::put('crawl_job_keys', $keys, 86400);
        }
    }
}
