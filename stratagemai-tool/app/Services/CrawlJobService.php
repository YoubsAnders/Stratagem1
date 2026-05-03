<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Models\CrawlerJob;
use Illuminate\Support\Str;

class CrawlJobService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected int $cacheDuration;

    public function __construct()
    {
        $this->baseUrl = config('services.crawler_api.crawl_url', 'http://localhost:5002');
        $this->apiKey = config('services.crawler_api.key', 'your-secret-api-key-change-this');
        $this->cacheDuration = config('services.crawler_api.cache_duration', 30);
    }

    public function getHeaders(): array
    {
        return [
            'X-API-Key' => $this->apiKey,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ];
    }

    public function startBatchCrawl(array $keywords = [], array $competitors = []): array
    {
        try {
            // First, create the job in the database
            $jobId = Str::uuid()->toString();
            
            $job = CrawlerJob::create([
                'job_id' => $jobId,
                'status' => 'pending',
                'keywords' => $keywords,
                'competitors' => $competitors,
                'progress' => [
                    'percentage' => 0,
                    'keywords_processed' => 0,
                    'competitors_processed' => 0,
                    'articles_found' => 0,
                    'results_saved' => 0,
                ],
                'metadata' => [
                    'created_via' => 'laravel_ui',
                    'estimated_time_minutes' => $this->estimateJobTime($keywords, $competitors),
                ],
            ]);

            // Then notify the Python API
            try {
                $response = Http::timeout(60)
                    ->connectTimeout(10)
                    ->withHeaders($this->getHeaders())
                    ->post("{$this->baseUrl}/api/crawl-batch", [
                        'job_id' => $jobId,
                        'keywords' => $keywords,
                        'competitors' => $competitors
                    ]);

                if ($response->successful()) {
                    $data = $response->json();
                    
                    // Update job with Python API response
                    $job->update([
                        'status' => 'running',
                        'started_at' => now(),
                        'metadata' => array_merge($job->metadata ?? [], [
                            'python_response' => $data,
                        ]),
                    ]);
                    
                    return [
                        'status' => 'success',
                        'job_id' => $jobId,
                        'message' => 'Crawl job started successfully',
                        'estimated_time_minutes' => $job->metadata['estimated_time_minutes'] ?? 0
                    ];
                } else {
                    // Mark job as failed if Python API fails
                    $job->update([
                        'status' => 'failed',
                        'error_message' => $response->json('error') ?? 'Python API failed to start job',
                        'completed_at' => now(),
                    ]);
                    
                    return [
                        'status' => 'error',
                        'message' => 'Failed to start crawl job: ' . ($response->json('error') ?? 'Unknown error')
                    ];
                }
            } catch (\Exception $e) {
                // Mark job as failed if Python API is unavailable
                $job->update([
                    'status' => 'failed',
                    'error_message' => 'Python API unavailable: ' . $e->getMessage(),
                    'completed_at' => now(),
                ]);
                
                Log::error('Python API unavailable for job start', ['job_id' => $jobId, 'error' => $e->getMessage()]);
                return [
                    'status' => 'error',
                    'message' => 'Python API unavailable: ' . $e->getMessage()
                ];
            }

        } catch (\Exception $e) {
            Log::error('Crawl Job Start Error', ['error' => $e->getMessage()]);
            return [
                'status' => 'error',
                'message' => 'Error starting crawl job: ' . $e->getMessage()
            ];
        }
    }

    public function createJob(string $jobId, array $keywords = [], array $competitors = [], array $metadata = []): CrawlerJob
    {
        // Check if job already exists
        $existingJob = CrawlerJob::where('job_id', $jobId)->first();
        
        if ($existingJob) {
            // Update existing job with new data
            $existingJob->update([
                'keywords' => $keywords,
                'competitors' => $competitors,
                'metadata' => array_merge($existingJob->metadata ?? [], $metadata),
                'updated_at' => now(),
            ]);
            return $existingJob;
        }
        
        // Create new job
        return CrawlerJob::create([
            'job_id' => $jobId,
            'status' => 'pending',
            'keywords' => $keywords,
            'competitors' => $competitors,
            'progress' => [
                'percentage' => 0,
                'keywords_processed' => 0,
                'competitors_processed' => 0,
                'articles_found' => 0,
                'results_saved' => 0,
            ],
            'metadata' => $metadata,
        ]);
    }

    public function getJobStatus(string $jobId): array
    {
        try {
            // First, try to get from database
            $job = CrawlerJob::where('job_id', $jobId)->first();
            
            if ($job) {
                return [
                    'status' => 'success',
                    'job' => [
                        'job_id' => $job->job_id,
                        'status' => $job->status,
                        'keywords' => $job->keywords ?? [],
                        'competitors' => $job->competitors ?? [],
                        'progress' => $job->progress ?? [],
                        'created_at' => $job->created_at?->toISOString(),
                        'started_at' => $job->started_at?->toISOString(),
                        'completed_at' => $job->completed_at?->toISOString(),
                        'error_message' => $job->error_message,
                        'retry_count' => $job->retry_count,
                        'metadata' => $job->metadata ?? [],
                    ]
                ];
            }

            // Fallback to Python API if not in database
            $response = Http::timeout(30)
                ->connectTimeout(5)
                ->withHeaders($this->getHeaders())
                ->get("{$this->baseUrl}/api/crawl-status/{$jobId}");

            if ($response->successful()) {
                return $response->json();
            }

            return [
                'status' => 'error',
                'message' => 'Job not found in database or Python API'
            ];

        } catch (\Exception $e) {
            Log::error('Crawl Job Status Error', ['error' => $e->getMessage()]);
            return [
                'status' => 'error',
                'message' => 'Error getting job status: ' . $e->getMessage()
            ];
        }
    }

    public function listJobs(): array
    {
        try {
            // Get jobs from database
            $jobs = CrawlerJob::orderBy('created_at', 'desc')->get();
            
            $jobsArray = $jobs->map(function ($job) {
                return [
                    'job_id' => $job->job_id,
                    'status' => $job->status,
                    'keywords' => $job->keywords ?? [],
                    'competitors' => $job->competitors ?? [],
                    'progress' => $job->progress ?? [],
                    'created_at' => $job->created_at?->toISOString(),
                    'started_at' => $job->started_at?->toISOString(),
                    'completed_at' => $job->completed_at?->toISOString(),
                    'error_message' => $job->error_message,
                    'retry_count' => $job->retry_count,
                    'metadata' => $job->metadata ?? [],
                ];
            })->toArray();

            return [
                'status' => 'success',
                'jobs' => $jobsArray
            ];

        } catch (\Exception $e) {
            Log::error('Crawl Jobs List Error', ['error' => $e->getMessage()]);
            return [
                'status' => 'error',
                'message' => 'Error listing jobs: ' . $e->getMessage()
            ];
        }
    }

    public function cancelJob(string $jobId): array
    {
        try {
            // First, update the database
            $job = CrawlerJob::where('job_id', $jobId)->first();
            
            if (!$job) {
                return [
                    'status' => 'error',
                    'message' => 'Job not found'
                ];
            }
            
            if ($job->status === 'completed' || $job->status === 'failed' || $job->status === 'cancelled') {
                return [
                    'status' => 'error',
                    'message' => 'Job cannot be cancelled in its current state'
                ];
            }
            
            // Update database status
            $job->update([
                'status' => 'cancelled',
                'completed_at' => now(),
            ]);
            
            // Then notify Python API (optional - for cleanup)
            try {
                $response = Http::timeout(10)
                    ->withHeaders($this->getHeaders())
                    ->post("{$this->baseUrl}/api/crawl-cancel/{$jobId}");

                if ($response->successful()) {
                    return [
                        'status' => 'success',
                        'message' => 'Job cancelled successfully'
                    ];
                } else {
                    // Still return success since database was updated
                    Log::warning('Python API failed to cancel job, but database was updated', [
                        'job_id' => $jobId,
                        'error' => $response->json('error')
                    ]);
                    return [
                        'status' => 'success',
                        'message' => 'Job cancelled successfully (Python API notification failed)'
                    ];
                }
            } catch (\Exception $e) {
                // Still return success since database was updated
                Log::warning('Python API unavailable for job cancellation, but database was updated', [
                    'job_id' => $jobId,
                    'error' => $e->getMessage()
                ]);
                return [
                    'status' => 'success',
                    'message' => 'Job cancelled successfully (Python API unavailable)'
                ];
            }

        } catch (\Exception $e) {
            Log::error('Crawl Job Cancel Error', ['error' => $e->getMessage()]);
            return [
                'status' => 'error',
                'message' => 'Error cancelling job: ' . $e->getMessage()
            ];
        }
    }

    public function stopJob(string $jobId): array
    {
        try {
            $job = CrawlerJob::where('job_id', $jobId)->first();
            
            if (!$job) {
                return [
                    'status' => 'error',
                    'message' => 'Job not found'
                ];
            }
            
            if ($job->status !== 'running') {
                return [
                    'status' => 'error',
                    'message' => 'Only running jobs can be stopped'
                ];
            }
            
            // Update database status
            $job->update([
                'status' => 'stopped',
                'completed_at' => now(),
                'error_message' => 'Job stopped by user'
            ]);
            
            // Notify Python API to stop the job
            try {
                $response = Http::timeout(10)
                    ->withHeaders($this->getHeaders())
                    ->post("{$this->baseUrl}/api/crawl-stop/{$jobId}");

                if ($response->successful()) {
                    return [
                        'status' => 'success',
                        'message' => 'Job stopped successfully'
                    ];
                } else {
                    // Still return success since database was updated
                    Log::warning('Python API failed to stop job, but database was updated', [
                        'job_id' => $jobId,
                        'error' => $response->json('error')
                    ]);
                    return [
                        'status' => 'success',
                        'message' => 'Job stopped successfully (Python API notification failed)'
                    ];
                }
            } catch (\Exception $e) {
                // Still return success since database was updated
                Log::warning('Python API unavailable for job stop, but database was updated', [
                    'job_id' => $jobId,
                    'error' => $e->getMessage()
                ]);
                return [
                    'status' => 'success',
                    'message' => 'Job stopped successfully (Python API unavailable)'
                ];
            }

        } catch (\Exception $e) {
            Log::error('Crawl Job Stop Error', ['error' => $e->getMessage()]);
            return [
                'status' => 'error',
                'message' => 'Error stopping job: ' . $e->getMessage()
            ];
        }
    }

    public function rerunJob(string $jobId): array
    {
        try {
            $job = CrawlerJob::where('job_id', $jobId)->first();
            
            if (!$job) {
                return [
                    'status' => 'error',
                    'message' => 'Job not found'
                ];
            }
            
            if (!in_array($job->status, ['failed', 'stopped', 'completed'])) {
                return [
                    'status' => 'error',
                    'message' => 'Only failed, stopped, or completed jobs can be rerun'
                ];
            }
            
            // Reset job status for rerun
            $job->update([
                'status' => 'pending',
                'started_at' => null,
                'completed_at' => null,
                'error_message' => null,
                'progress' => [
                    'percentage' => 0,
                    'keywords_processed' => 0,
                    'competitors_processed' => 0,
                    'articles_found' => 0,
                    'results_saved' => 0,
                ],
                'retry_count' => $job->retry_count + 1,
            ]);
            
            // Notify Python API to start the job
            try {
                $response = Http::timeout(60)
                    ->connectTimeout(10)
                    ->withHeaders($this->getHeaders())
                    ->post("{$this->baseUrl}/api/crawl-batch", [
                        'job_id' => $jobId,
                        'keywords' => $job->keywords ?? [],
                        'competitors' => $job->competitors ?? []
                    ]);

                if ($response->successful()) {
                    $data = $response->json();
                    
                    // Update job with Python API response
                    $job->update([
                        'status' => 'running',
                        'started_at' => now(),
                        'metadata' => array_merge($job->metadata ?? [], [
                            'python_response' => $data,
                            'rerun_at' => now()->toISOString(),
                        ]),
                    ]);
                    
                    return [
                        'status' => 'success',
                        'message' => 'Job rerun successfully'
                    ];
                } else {
                    // Mark job as failed if Python API fails
                    $job->update([
                        'status' => 'failed',
                        'error_message' => $response->json('error') ?? 'Python API failed to start job',
                        'completed_at' => now(),
                    ]);
                    
                    return [
                        'status' => 'error',
                        'message' => 'Failed to rerun job: ' . ($response->json('error') ?? 'Unknown error')
                    ];
                }
            } catch (\Exception $e) {
                // Mark job as failed if Python API is unavailable
                $job->update([
                    'status' => 'failed',
                    'error_message' => 'Python API unavailable: ' . $e->getMessage(),
                    'completed_at' => now(),
                ]);
                
                Log::error('Python API unavailable for job rerun', ['job_id' => $jobId, 'error' => $e->getMessage()]);
                return [
                    'status' => 'error',
                    'message' => 'Python API unavailable: ' . $e->getMessage()
                ];
            }

        } catch (\Exception $e) {
            Log::error('Crawl Job Rerun Error', ['error' => $e->getMessage()]);
            return [
                'status' => 'error',
                'message' => 'Error rerunning job: ' . $e->getMessage()
            ];
        }
    }

    public function deleteJob(string $jobId): array
    {
        try {
            $job = CrawlerJob::where('job_id', $jobId)->first();
            
            if (!$job) {
                return [
                    'status' => 'error',
                    'message' => 'Job not found'
                ];
            }
            
            // Only allow deletion of non-running jobs
            if ($job->status === 'running') {
                return [
                    'status' => 'error',
                    'message' => 'Cannot delete a running job. Stop it first.'
                ];
            }
            
            // Delete the job from database
            $job->delete();
            
            return [
                'status' => 'success',
                'message' => 'Job deleted successfully'
            ];

        } catch (\Exception $e) {
            Log::error('Crawl Job Delete Error', ['error' => $e->getMessage()]);
            return [
                'status' => 'error',
                'message' => 'Error deleting job: ' . $e->getMessage()
            ];
        }
    }


    public function formatKeywordsForApi(array $keywords): array
    {
        return array_map(function ($keyword) {
            return [
                'id' => $keyword->id,
                'phrase' => $keyword->phrase,
                'primary_language_code' => $keyword->primary_language_code ?? 'fr',
                'primary_country_code' => $keyword->primary_country_code ?? 'CM'
            ];
        }, $keywords);
    }

    public function formatCompetitorsForApi(array $competitors): array
    {
        return array_map(function ($competitor) {
            return [
                'id' => $competitor->id,
                'name' => $competitor->name,
                'website_url' => $competitor->website_url,
                'primary_language_code' => $competitor->primary_language_code ?? 'fr',
                'primary_country_code' => $competitor->primary_country_code ?? 'CM'
            ];
        }, $competitors);
    }

    public function getJobProgress(string $jobId): array
    {
        $status = $this->getJobStatus($jobId);
        
        if ($status['status'] !== 'success') {
            return [
                'status' => 'error',
                'message' => $status['message'] ?? 'Failed to get progress'
            ];
        }

        $job = $status['job'];
        $progress = $job['progress'] ?? [];
        
        // Calculate progress percentage
        $totalItems = count($job['keywords'] ?? []) + count($job['competitors'] ?? []);
        $processedItems = ($progress['keywords_processed'] ?? 0) + ($progress['competitors_processed'] ?? 0);
        $percentage = $totalItems > 0 ? round(($processedItems / $totalItems) * 100) : 0;

        return [
            'status' => 'success',
            'job_status' => $job['status'],
            'progress_percentage' => $percentage,
            'stage' => $progress['stage'] ?? 'initializing',
            'current_keyword' => $progress['current_keyword'] ?? null,
            'current_competitor' => $progress['current_competitor'] ?? null,
            'articles_found' => $progress['articles_found'] ?? 0,
            'results_saved' => $progress['results_saved'] ?? 0,
            'created_at' => $job['created_at'],
            'started_at' => $job['started_at'],
            'completed_at' => $job['completed_at'],
            'error_message' => $job['error_message'] ?? null,
            // Add detailed statistics for the view
            'total_keywords' => count($job['keywords'] ?? []),
            'total_competitors' => count($job['competitors'] ?? []),
            'keywords_processed' => $progress['keywords_processed'] ?? 0,
            'competitors_processed' => $progress['competitors_processed'] ?? 0,
            'keywords_failed' => $progress['keywords_failed'] ?? 0,
            'competitors_failed' => $progress['competitors_failed'] ?? 0,
            // Include the actual keywords and competitors arrays for stats calculation
            'keywords' => $job['keywords'] ?? [],
            'competitors' => $job['competitors'] ?? [],
        ];
    }

    public function getStreamUrl(string $jobId): string
    {
        return "{$this->baseUrl}/api/crawl-stream/{$jobId}";
    }

    public function getStreamHeaders(): array
    {
        return [
            'X-API-Key' => $this->apiKey,
            'Accept' => 'text/event-stream',
            'Cache-Control' => 'no-cache'
        ];
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    public function isHealthy(): bool
    {
        try {
            $response = Http::timeout(10)
                ->connectTimeout(5)
                ->withHeaders($this->getHeaders())
                ->get("{$this->baseUrl}/api/crawl-health");

            return $response->successful() && 
                   ($response->json('status') === 'healthy');
        } catch (\Exception $e) {
            Log::error('Health check failed', ['error' => $e->getMessage()]);
            return false;
        }
    }

    private function estimateJobTime(array $keywords, array $competitors): int
    {
        // Simple estimation: 2 minutes per keyword + 1 minute per competitor
        $keywordTime = count($keywords) * 2;
        $competitorTime = count($competitors) * 1;
        $totalTime = $keywordTime + $competitorTime;
        
        // Minimum 1 minute, maximum 60 minutes
        return max(1, min(60, $totalTime));
    }

    // Additional methods needed by CrawlerJobController
    public function getJob(string $jobId): ?CrawlerJob
    {
        return CrawlerJob::where('job_id', $jobId)->first();
    }

    public function updateJobProgress(string $jobId, array $progress): bool
    {
        try {
            $job = CrawlerJob::where('job_id', $jobId)->first();
            if (!$job) {
                Log::warning("Job not found for progress update", ['job_id' => $jobId]);
                return false;
            }

            Log::info("📊 Updating job progress", [
                'job_id' => $jobId,
                'current_progress' => $job->progress,
                'new_progress' => $progress
            ]);

            $job->update(['progress' => $progress]);
            
            Log::info("✅ Job progress updated successfully", [
                'job_id' => $jobId,
                'updated_progress' => $job->fresh()->progress
            ]);
            
            return true;
        } catch (\Exception $e) {
            Log::error('Error updating job progress', [
                'job_id' => $jobId,
                'progress' => $progress,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    public function markJobAsStarted(string $jobId): bool
    {
        try {
            $job = CrawlerJob::where('job_id', $jobId)->first();
            if (!$job) {
                return false;
            }

            $job->update([
                'status' => 'running',
                'started_at' => now()
            ]);
            return true;
        } catch (\Exception $e) {
            Log::error('Error marking job as started', ['error' => $e->getMessage()]);
            return false;
        }
    }

    public function markJobAsCompleted(string $jobId): bool
    {
        try {
            $job = CrawlerJob::where('job_id', $jobId)->first();
            if (!$job) {
                return false;
            }

            $job->update([
                'status' => 'completed',
                'completed_at' => now()
            ]);
            return true;
        } catch (\Exception $e) {
            Log::error('Error marking job as completed', ['error' => $e->getMessage()]);
            return false;
        }
    }

    public function markJobAsFailed(string $jobId, string $errorMessage = null): bool
    {
        try {
            $job = CrawlerJob::where('job_id', $jobId)->first();
            if (!$job) {
                return false;
            }

            $job->update([
                'status' => 'failed',
                'error_message' => $errorMessage,
                'completed_at' => now()
            ]);
            return true;
        } catch (\Exception $e) {
            Log::error('Error marking job as failed', ['error' => $e->getMessage()]);
            return false;
        }
    }

    public function markJobAsCancelled(string $jobId): bool
    {
        try {
            $job = CrawlerJob::where('job_id', $jobId)->first();
            if (!$job) {
                return false;
            }

            $job->update([
                'status' => 'cancelled',
                'completed_at' => now()
            ]);
            return true;
        } catch (\Exception $e) {
            Log::error('Error marking job as cancelled', ['error' => $e->getMessage()]);
            return false;
        }
    }

    public function getJobs(array $filters = []): \Illuminate\Database\Eloquent\Collection
    {
        $query = CrawlerJob::query();

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        $limit = $filters['limit'] ?? 50;
        return $query->orderBy('created_at', 'desc')->limit($limit)->get();
    }

    public function getJobStats(): array
    {
        $stats = CrawlerJob::selectRaw('
            COUNT(*) as total,
            COUNT(CASE WHEN status = "pending" THEN 1 END) as pending,
            COUNT(CASE WHEN status = "running" THEN 1 END) as running,
            COUNT(CASE WHEN status = "completed" THEN 1 END) as completed,
            COUNT(CASE WHEN status = "failed" THEN 1 END) as failed,
            COUNT(CASE WHEN status = "cancelled" THEN 1 END) as cancelled,
            COUNT(CASE WHEN status = "stopped" THEN 1 END) as stopped
        ')->first();

        return [
            'total' => $stats->total ?? 0,
            'pending' => $stats->pending ?? 0,
            'running' => $stats->running ?? 0,
            'completed' => $stats->completed ?? 0,
            'failed' => $stats->failed ?? 0,
            'cancelled' => $stats->cancelled ?? 0,
            'stopped' => $stats->stopped ?? 0,
        ];
    }
}
