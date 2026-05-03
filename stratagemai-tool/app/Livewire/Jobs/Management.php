<?php

namespace App\Livewire\Jobs;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use App\Models\CrawlerJob;
use App\Services\CrawlJobService;
use Illuminate\Support\Facades\Log;

class Management extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';
    public string $sortBy = 'created_at';
    public string $sortDirection = 'desc';
    public int $perPage = 15;
    public bool $autoRefresh = true;
    public int $refreshInterval = 10; // seconds
    
    // Modal properties
    public bool $showResultsModal = false;
    public string $selectedJobId = '';
    public array $selectedJobData = [];
    public bool $isLoadingJobData = false;

    protected ?CrawlJobService $crawlService = null;

    public function mount()
    {
        $this->crawlService = app(CrawlJobService::class);
    }

    protected function ensureCrawlService(): void
    {
        if (!$this->crawlService) {
            $this->crawlService = app(CrawlJobService::class);
        }
    }

    public function getJobsProperty()
    {
        try {
            // Query jobs directly from database
            $query = CrawlerJob::query();
            
            // Apply search filter
            if ($this->search) {
                $searchTerm = strtolower($this->search);
                $query->where(function ($q) use ($searchTerm) {
                    $q->whereRaw('LOWER(job_id) LIKE ?', ["%{$searchTerm}%"])
                      ->orWhereRaw('LOWER(status) LIKE ?', ["%{$searchTerm}%"])
                      ->orWhereRaw('LOWER(CAST(keywords AS TEXT)) LIKE ?', ["%{$searchTerm}%"])
                      ->orWhereRaw('LOWER(CAST(competitors AS TEXT)) LIKE ?', ["%{$searchTerm}%"]);
                });
            }
            
            // Apply status filter
            if ($this->statusFilter) {
                $query->where('status', $this->statusFilter);
            }
            
            // Apply sorting
            $sortField = match($this->sortBy) {
                'created_at' => 'created_at',
                'status' => 'status',
                'progress' => 'progress->percentage',
                default => 'created_at'
            };
            
            $query->orderBy($sortField, $this->sortDirection);
            
            // Get paginated results
            $jobs = $query->paginate($this->perPage);
            
            // Transform to array format for compatibility with existing view
            $jobs->getCollection()->transform(function ($job) {
                return [
                    'job_id' => $job->job_id,
                    'status' => $job->status,
                    'keywords' => $job->keywords ?? [],
                    'competitors' => $job->competitors ?? [],
                    'progress' => $job->progress ?? [
                        'percentage' => 0,
                        'keywords_processed' => 0,
                        'competitors_processed' => 0,
                        'articles_found' => 0,
                        'results_saved' => 0,
                    ],
                    'created_at' => $job->created_at?->toISOString(),
                    'started_at' => $job->started_at?->toISOString(),
                    'completed_at' => $job->completed_at?->toISOString(),
                    'error_message' => $job->error_message,
                    'retry_count' => $job->retry_count,
                    'metadata' => $job->metadata ?? [],
                ];
            });
            
            return $jobs;
            
        } catch (\Exception $e) {
            Log::error('Error fetching jobs from database', ['error' => $e->getMessage()]);
            return collect();
        }
    }

    public function getJobStatsProperty()
    {
        try {
            // Get stats directly from database for better performance
            $stats = CrawlerJob::selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as running,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as failed,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as stopped,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as cancelled
            ', ['running', 'completed', 'failed', 'stopped', 'cancelled'])
            ->first();
            
            return [
                'total' => $stats->total ?? 0,
                'running' => $stats->running ?? 0,
                'completed' => $stats->completed ?? 0,
                'failed' => $stats->failed ?? 0,
                'stopped' => $stats->stopped ?? 0,
                'cancelled' => $stats->cancelled ?? 0,
            ];
        } catch (\Exception $e) {
            Log::error('Error fetching job stats from database', ['error' => $e->getMessage()]);
            return [
                'total' => 0,
                'running' => 0,
                'completed' => 0,
                'failed' => 0,
                'stopped' => 0,
                'cancelled' => 0,
            ];
        }
    }

    public function sortBy($field)
    {
        if ($this->sortBy === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function refresh()
    {
        // Force refresh of jobs data
        $this->dispatch('$refresh');
    }

    public function toggleAutoRefresh()
    {
        $this->autoRefresh = !$this->autoRefresh;
    }

    public function cancelJob($jobId)
    {
        try {
            // First, update the database
            $job = CrawlerJob::where('job_id', $jobId)->first();
            
            if (!$job) {
                $this->dispatch('showToast', message: 'Job not found', type: 'danger');
                return;
            }
            
            if ($job->status === 'completed' || $job->status === 'failed' || $job->status === 'cancelled') {
                $this->dispatch('showToast', message: 'Job cannot be cancelled in its current state', type: 'warning');
                return;
            }
            
            // Update database status
            $job->update([
                'status' => 'cancelled',
                'completed_at' => now(),
            ]);
            
            // Then notify Python API (optional - for cleanup)
            $this->ensureCrawlService();
            try {
                $this->crawlService->cancelJob($jobId);
            } catch (\Exception $e) {
                Log::warning('Failed to notify Python API of job cancellation', ['error' => $e->getMessage()]);
                // Don't fail the operation if Python API is unavailable
            }
            
            $this->dispatch('showToast', 
                message: 'Job cancelled successfully', 
                type: 'success'
            );
            $this->refresh();
            
        } catch (\Exception $e) {
            Log::error('Error cancelling job', ['job_id' => $jobId, 'error' => $e->getMessage()]);
            $this->dispatch('showToast', 
                message: 'Error cancelling job: ' . $e->getMessage(), 
                type: 'danger'
            );
        }
    }

    public function rerunJob($jobId)
    {
        try {
            $this->ensureCrawlService();
            $result = $this->crawlService->rerunJob($jobId);
            
            if ($result['status'] === 'success') {
                $this->dispatch('showToast', 
                    message: $result['message'], 
                    type: 'success'
                );
                $this->refresh();
            } else {
                $this->dispatch('showToast', 
                    message: $result['message'], 
                    type: 'danger'
                );
            }
            
        } catch (\Exception $e) {
            Log::error('Error rerunning job', [
                'job_id' => $jobId,
                'error' => $e->getMessage()
            ]);
            $this->dispatch('showToast', 
                message: 'Failed to rerun job: ' . $e->getMessage(), 
                type: 'danger'
            );
        }
    }

    public function stopJob($jobId)
    {
        try {
            $this->ensureCrawlService();
            $result = $this->crawlService->stopJob($jobId);
            
            if ($result['status'] === 'success') {
                $this->dispatch('showToast', 
                    message: $result['message'], 
                    type: 'success'
                );
                $this->refresh();
            } else {
                $this->dispatch('showToast', 
                    message: $result['message'], 
                    type: 'danger'
                );
            }
            
        } catch (\Exception $e) {
            Log::error('Error stopping job', [
                'job_id' => $jobId,
                'error' => $e->getMessage()
            ]);
            $this->dispatch('showToast', 
                message: 'Failed to stop job: ' . $e->getMessage(), 
                type: 'danger'
            );
        }
    }

    #[On('delete')]
    public function delete($jobId)
    {
        try {
            $this->ensureCrawlService();
            $result = $this->crawlService->deleteJob($jobId);
            
            if ($result['status'] === 'success') {
                $this->dispatch('showToast', 
                    message: $result['message'], 
                    type: 'success'
                );
                $this->refresh();
            } else {
                $this->dispatch('showToast', 
                    message: $result['message'], 
                    type: 'danger'
                );
            }
            
        } catch (\Exception $e) {
            Log::error('Error deleting job', [
                'job_id' => $jobId,
                'error' => $e->getMessage()
            ]);
            $this->dispatch('showToast', 
                message: 'Failed to delete job: ' . $e->getMessage(), 
                type: 'danger'
            );
        }
    }

    public function viewJob($jobId)
    {
        try {
            // Query job directly from database
            $job = CrawlerJob::where('job_id', $jobId)->first();
            
            if (!$job) {
                $this->dispatch('showToast', message: 'Job not found', type: 'danger');
                return;
            }
            
            if ($job->status !== 'completed') {
                $this->dispatch('showToast', message: 'Results are only available for completed jobs', type: 'warning');
                return;
            }
            
            $this->selectedJobId = $jobId;
            $this->isLoadingJobData = true;
            $this->showResultsModal = true;
            $this->loadJobData();
            
        } catch (\Exception $e) {
            Log::error('Error viewing job', ['job_id' => $jobId, 'error' => $e->getMessage()]);
            $this->dispatch('showToast', message: 'Error accessing job: ' . $e->getMessage(), type: 'danger');
        }
    }

    public function loadJobData()
    {
        try {
            $this->ensureCrawlService();
            $result = $this->crawlService->getJobProgress($this->selectedJobId);
            
            if ($result['status'] === 'success') {
                $this->selectedJobData = $result;
            } else {
                $this->selectedJobData = [
                    'total_keywords' => 0,
                    'total_competitors' => 0,
                    'keywords_processed' => 0,
                    'competitors_processed' => 0,
                    'keywords_failed' => 0,
                    'competitors_failed' => 0,
                    'articles_found' => 0,
                    'results_saved' => 0,
                ];
            }
        } catch (\Exception $e) {
            Log::error('Error loading job data', ['job_id' => $this->selectedJobId, 'error' => $e->getMessage()]);
            $this->selectedJobData = [
                'total_keywords' => 0,
                'total_competitors' => 0,
                'keywords_processed' => 0,
                'competitors_processed' => 0,
                'keywords_failed' => 0,
                'competitors_failed' => 0,
                'articles_found' => 0,
                'results_saved' => 0,
            ];
        }
        
        $this->isLoadingJobData = false;
    }

    public function closeResultsModal()
    {
        $this->showResultsModal = false;
        $this->selectedJobId = '';
        $this->selectedJobData = [];
        $this->isLoadingJobData = false;
    }

    public function refreshJobData()
    {
        $this->isLoadingJobData = true;
        $this->loadJobData();
    }

    public function getFilteredStats()
    {
        // Use cached stats to avoid heavy database queries
        $cacheKey = "crawl_results_stats_{$this->selectedJobId}";
        
        return \Illuminate\Support\Facades\Cache::remember($cacheKey, 300, function () {
            try {
                $keywordIds = [];
                $competitorIds = [];
                
                // Extract IDs from job data
                if (isset($this->selectedJobData['keywords']) && is_array($this->selectedJobData['keywords'])) {
                    $keywordIds = array_column($this->selectedJobData['keywords'], 'id');
                }
                
                if (isset($this->selectedJobData['competitors']) && is_array($this->selectedJobData['competitors'])) {
                    $competitorIds = array_column($this->selectedJobData['competitors'], 'id');
                }
                
                // If no specific keywords/competitors, return job data stats
                if (empty($keywordIds) && empty($competitorIds)) {
                    return [
                        'total_captured' => $this->selectedJobData['articles_found'] ?? 0,
                        'positive_sentiment' => 0,
                        'negative_sentiment' => 0,
                        'neutral_sentiment' => 0,
                        'success_rate' => $this->getSuccessRateProperty(),
                    ];
                }
                
                // Use the existing ultra-optimized indexes
                $query = \App\Models\CapturedInformation::query();
                
                // Build optimized OR conditions using existing indexes
                $query->where(function($q) use ($keywordIds, $competitorIds) {
                    if (!empty($keywordIds)) {
                        $q->where(function($subQ) use ($keywordIds) {
                            $subQ->where('monitorable_type', \App\Models\Keyword::class)
                                 ->whereIn('monitorable_id', $keywordIds);
                        });
                    }
                    
                    if (!empty($competitorIds)) {
                        $q->orWhere(function($subQ) use ($competitorIds) {
                            $subQ->where('monitorable_type', \App\Models\Competitor::class)
                                 ->whereIn('monitorable_id', $competitorIds);
                        });
                    }
                });
                
                // Filter by date range if job has start time
                if (isset($this->selectedJobData['started_at'])) {
                    $query->where('date_captured', '>=', $this->selectedJobData['started_at']);
                }
                
                // Use a single optimized query with conditional aggregation
                $stats = $query->selectRaw('
                    COUNT(*) as total_captured,
                    COUNT(*) FILTER (WHERE sentiment = ?) as positive_sentiment,
                    COUNT(*) FILTER (WHERE sentiment = ?) as negative_sentiment,
                    COUNT(*) FILTER (WHERE sentiment = ?) as neutral_sentiment
                ', ['positive', 'negative', 'neutral'])
                ->first();
                
                return [
                    'total_captured' => $stats->total_captured ?? 0,
                    'positive_sentiment' => $stats->positive_sentiment ?? 0,
                    'negative_sentiment' => $stats->negative_sentiment ?? 0,
                    'neutral_sentiment' => $stats->neutral_sentiment ?? 0,
                    'success_rate' => $this->getSuccessRateProperty(),
                ];
                
            } catch (\Exception $e) {
                \Log::error('Error getting filtered stats for job ' . $this->selectedJobId, ['error' => $e->getMessage()]);
                return [
                    'total_captured' => $this->selectedJobData['articles_found'] ?? 0,
                    'positive_sentiment' => 0,
                    'negative_sentiment' => 0,
                    'neutral_sentiment' => 0,
                    'success_rate' => $this->getSuccessRateProperty(),
                ];
            }
        });
    }

    public function getSuccessRateProperty()
    {
        $total = ($this->selectedJobData['total_keywords'] ?? 0) + ($this->selectedJobData['total_competitors'] ?? 0);
        if ($total === 0) return 0;
        
        $processed = ($this->selectedJobData['keywords_processed'] ?? 0) + ($this->selectedJobData['competitors_processed'] ?? 0);
        return round(($processed / $total) * 100);
    }

    public function getCapturedDataUrl()
    {
        $params = [];
        
        // Add keyword IDs if available
        if (isset($this->selectedJobData['keywords']) && is_array($this->selectedJobData['keywords'])) {
            $keywordIds = array_column($this->selectedJobData['keywords'], 'id');
            if (!empty($keywordIds)) {
                $params['keyword_ids'] = $keywordIds;
            }
        }
        
        // Add competitor IDs if available
        if (isset($this->selectedJobData['competitors']) && is_array($this->selectedJobData['competitors'])) {
            $competitorIds = array_column($this->selectedJobData['competitors'], 'id');
            if (!empty($competitorIds)) {
                $params['competitor_ids'] = $competitorIds;
            }
        }
        
        // Add start date if available
        if (isset($this->selectedJobData['started_at'])) {
            $params['start_date'] = $this->selectedJobData['started_at'];
        }
        
        return route('captured-data', $params);
    }

    public function clearFilters()
    {
        $this->search = '';
        $this->statusFilter = '';
        $this->sortBy = 'created_at';
        $this->sortDirection = 'desc';
    }

    public function getStatusColor($status)
    {
        return match($status) {
            'pending' => 'warning',
            'running' => 'primary',
            'completed' => 'success',
            'failed' => 'danger',
            'stopped' => 'info',
            'cancelled' => 'secondary',
            default => 'light'
        };
    }

    public function getStatusIcon($status)
    {
        return match($status) {
            'pending' => 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
            'running' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15',
            'completed' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
            'failed' => 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
            'cancelled' => 'M6 18L18 6M6 6l12 12',
            default => 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'
        };
    }

    public function formatJobId($jobId)
    {
        return substr($jobId, 0, 8) . '...';
    }

    public function formatKeywords($keywords)
    {
        if (empty($keywords)) return 'None';
        
        $count = count($keywords);
        if ($count <= 2) {
            return implode(', ', array_column($keywords, 'phrase'));
        }
        
        $first = $keywords[0]['phrase'] ?? '';
        return $first . ' +' . ($count - 1) . ' more';
    }

    public function formatCompetitors($competitors)
    {
        if (empty($competitors)) return 'None';
        
        $count = count($competitors);
        if ($count <= 2) {
            return implode(', ', array_column($competitors, 'name'));
        }
        
        $first = $competitors[0]['name'] ?? '';
        return $first . ' +' . ($count - 1) . ' more';
    }

    public function formatDuration($startedAt, $completedAt = null)
    {
        if (!$startedAt) return 'N/A';
        
        $start = \Carbon\Carbon::parse($startedAt);
        $end = $completedAt ? \Carbon\Carbon::parse($completedAt) : \Carbon\Carbon::now();
        
        return $start->diffForHumans($end, true);
    }

    #[Layout('components.layouts.app')]
    #[Title('Crawl Jobs Management')]
    public function render()
    {
        $breadcrumbs = [
            ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard')],
            ['label' => 'Crawler', 'url' => route('jobs.management')],
            ['label' => 'Crawl Jobs'],
        ];

        return view('livewire.jobs.management', [
            'jobs' => $this->jobs,
            'jobStats' => $this->jobStats,
        ])->layout('components.layouts.app', [
            'breadcrumbs' => $breadcrumbs,
        ]);
    }
}
