<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Keyword;
use App\Models\Competitor;
use App\Models\ContinuousCrawlerConfig;
use App\Models\ContinuousCrawlerExecution;
use App\Models\CrawlerNotification;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ContinuousCrawlerController extends Controller
{
    /**
     * Get continuous crawler configuration
     */
    public function getConfig(): JsonResponse
    {
        try {
            $configs = ContinuousCrawlerConfig::all()->pluck('value', 'key')->toArray();
            
            return response()->json([
                'success' => true,
                'data' => $configs
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting continuous crawler config: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to get configuration'
            ], 500);
        }
    }

    /**
     * Update continuous crawler configuration
     */
    public function updateConfig(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'interval_hours' => 'integer|min:1|max:168', // 1 hour to 1 week
                'max_concurrent_executions' => 'integer|min:1|max:10',
                'memory_limit_mb' => 'integer|min:1024|max:8192',
                'cpu_limit_percent' => 'integer|min:10|max:100',
                'execution_timeout_minutes' => 'integer|min:5|max:480', // 5 min to 8 hours
                'max_retries' => 'integer|min:0|max:10',
                'retry_delay_minutes' => 'integer|min:1|max:1440', // 1 min to 24 hours
                'failure_threshold' => 'integer|min:1|max:20',
                'peak_hours_enabled' => 'boolean',
                'peak_start_hour' => 'integer|min:0|max:23',
                'peak_end_hour' => 'integer|min:0|max:23',
                'peak_reduced_interval_hours' => 'integer|min:1|max:168',
                'priority_weights' => 'array',
                'notifications' => 'array'
            ]);

            foreach ($validated as $key => $value) {
                ContinuousCrawlerConfig::updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => json_encode($value),
                        'updated_at' => now()
                    ]
                );
            }

            // Log configuration change
            CrawlerNotification::create([
                'type' => 'configuration_change',
                'title' => 'Configuration Updated',
                'message' => 'Continuous crawler configuration has been updated',
                'metadata' => ['updated_fields' => array_keys($validated)]
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Configuration updated successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Error updating continuous crawler config: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update configuration'
            ], 500);
        }
    }

    /**
     * Get targets ready for crawling
     */
    public function getTargets(): JsonResponse
    {
        try {
            $now = Carbon::now();
            
            // Get keywords ready for crawling
            $keywords = Keyword::where('crawl_status', '!=', 'disabled')
                ->where(function ($query) use ($now) {
                    $query->whereNull('next_crawl_at')
                          ->orWhere('next_crawl_at', '<=', $now);
                })
                ->where('consecutive_failures', '<', DB::table('continuous_crawler_config')
                    ->where('key', 'failure_threshold')
                    ->value('value') ?? 3)
                ->select('id', 'phrase', 'priority', 'next_crawl_at', 'consecutive_failures')
                ->get()
                ->map(function ($keyword) {
                    return [
                        'id' => $keyword->id,
                        'type' => 'keyword',
                        'phrase' => $keyword->phrase,
                        'name' => $keyword->phrase,
                        'priority' => $keyword->priority,
                        'next_crawl_at' => $keyword->next_crawl_at,
                        'consecutive_failures' => $keyword->consecutive_failures
                    ];
                });

            // Get competitors ready for crawling
            $competitors = Competitor::where('crawl_status', '!=', 'disabled')
                ->where(function ($query) use ($now) {
                    $query->whereNull('next_crawl_at')
                          ->orWhere('next_crawl_at', '<=', $now);
                })
                ->where('consecutive_failures', '<', DB::table('continuous_crawler_config')
                    ->where('key', 'failure_threshold')
                    ->value('value') ?? 3)
                ->select('id', 'name', 'priority', 'next_crawl_at', 'consecutive_failures')
                ->get()
                ->map(function ($competitor) {
                    return [
                        'id' => $competitor->id,
                        'type' => 'competitor',
                        'phrase' => $competitor->name,
                        'name' => $competitor->name,
                        'priority' => $competitor->priority,
                        'next_crawl_at' => $competitor->next_crawl_at,
                        'consecutive_failures' => $competitor->consecutive_failures
                    ];
                });

            $targets = $keywords->concat($competitors)->sortByDesc('priority')->values();

            return response()->json([
                'success' => true,
                'data' => $targets
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting targets for crawling: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to get targets'
            ], 500);
        }
    }

    /**
     * Update target statuses
     */
    public function updateStatuses(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'target_ids' => 'required|array',
                'target_ids.*' => 'string|uuid',
                'status' => 'required|in:pending,in_progress,completed,failed,disabled'
            ]);

            $targetIds = $validated['target_ids'];
            $status = $validated['status'];

            // Update keywords
            Keyword::whereIn('id', $targetIds)->update([
                'crawl_status' => $status,
                'updated_at' => now()
            ]);

            // Update competitors
            Competitor::whereIn('id', $targetIds)->update([
                'crawl_status' => $status,
                'updated_at' => now()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Target statuses updated successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Error updating target statuses: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update target statuses'
            ], 500);
        }
    }

    /**
     * Update target after successful crawl with results
     */
    public function updateSuccessful(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'target_id' => 'required|string|uuid',
                'target_type' => 'required|in:keyword,competitor',
                'results_found' => 'required|integer|min:0',
                'next_crawl_at' => 'required|date',
                'status' => 'required|in:completed'
            ]);

            $targetId = $validated['target_id'];
            $targetType = $validated['target_type'];
            $resultsFound = $validated['results_found'];
            $nextCrawlAt = $validated['next_crawl_at'];

            if ($targetType === 'keyword') {
                Keyword::where('id', $targetId)->update([
                    'crawl_status' => 'completed',
                    'last_crawled_at' => now(),
                    'next_crawl_at' => $nextCrawlAt,
                    'consecutive_failures' => 0, // Reset failure count
                    'updated_at' => now()
                ]);
            } else {
                Competitor::where('id', $targetId)->update([
                    'crawl_status' => 'completed',
                    'last_crawled_at' => now(),
                    'next_crawl_at' => $nextCrawlAt,
                    'consecutive_failures' => 0, // Reset failure count
                    'updated_at' => now()
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Target updated after successful crawl'
            ]);
        } catch (\Exception $e) {
            Log::error('Error updating target after successful crawl: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update target'
            ], 500);
        }
    }

    /**
     * Update target after successful crawl with no results
     */
    public function updateEmpty(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'target_id' => 'required|string|uuid',
                'target_type' => 'required|in:keyword,competitor',
                'status' => 'required|in:completed',
                'consecutive_failures' => 'required|integer|min:0'
            ]);

            $targetId = $validated['target_id'];
            $targetType = $validated['target_type'];
            $consecutiveFailures = $validated['consecutive_failures'];

            if ($targetType === 'keyword') {
                Keyword::where('id', $targetId)->update([
                    'crawl_status' => 'completed',
                    'last_crawled_at' => now(),
                    'consecutive_failures' => $consecutiveFailures,
                    'updated_at' => now()
                ]);
            } else {
                Competitor::where('id', $targetId)->update([
                    'crawl_status' => 'completed',
                    'last_crawled_at' => now(),
                    'consecutive_failures' => $consecutiveFailures,
                    'updated_at' => now()
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Target updated after empty crawl'
            ]);
        } catch (\Exception $e) {
            Log::error('Error updating target after empty crawl: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update target'
            ], 500);
        }
    }

    /**
     * Update target after failed crawl
     */
    public function updateFailed(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'target_id' => 'required|string|uuid',
                'target_type' => 'required|in:keyword,competitor',
                'error_message' => 'required|string|max:1000',
                'status' => 'required|in:failed'
            ]);

            $targetId = $validated['target_id'];
            $targetType = $validated['target_type'];
            $errorMessage = $validated['error_message'];

            if ($targetType === 'keyword') {
                $keyword = Keyword::find($targetId);
                if ($keyword) {
                    $keyword->update([
                        'crawl_status' => 'failed',
                        'consecutive_failures' => $keyword->consecutive_failures + 1,
                        'updated_at' => now()
                    ]);

                    // Check if should be disabled
                    $failureThreshold = DB::table('continuous_crawler_config')
                        ->where('key', 'failure_threshold')
                        ->value('value') ?? 3;
                    
                    if ($keyword->consecutive_failures >= $failureThreshold) {
                        $keyword->update(['crawl_status' => 'disabled']);
                    }
                }
            } else {
                $competitor = Competitor::find($targetId);
                if ($competitor) {
                    $competitor->update([
                        'crawl_status' => 'failed',
                        'consecutive_failures' => $competitor->consecutive_failures + 1,
                        'updated_at' => now()
                    ]);

                    // Check if should be disabled
                    $failureThreshold = DB::table('continuous_crawler_config')
                        ->where('key', 'failure_threshold')
                        ->value('value') ?? 3;
                    
                    if ($competitor->consecutive_failures >= $failureThreshold) {
                        $competitor->update(['crawl_status' => 'disabled']);
                    }
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Target updated after failed crawl'
            ]);
        } catch (\Exception $e) {
            Log::error('Error updating target after failed crawl: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update target'
            ], 500);
        }
    }

    /**
     * Create execution record with running status
     */
    public function createExecutionRecord(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'execution_id' => 'required|string',
                'status' => 'required|in:running,completed,failed',
                'targets_processed' => 'nullable|array',
                'results_found' => 'nullable|integer|min:0',
                'results_saved' => 'nullable|integer|min:0',
                'execution_time_seconds' => 'nullable|numeric|min:0',
                'memory_usage_mb' => 'nullable|numeric|min:0',
                'cpu_usage_percent' => 'nullable|numeric|min:0',
                'error_message' => 'nullable|string|max:1000'
            ]);

            $execution = ContinuousCrawlerExecution::create([
                'execution_id' => $validated['execution_id'],
                'status' => $validated['status'],
                'targets' => $validated['targets_processed'] ?? [],
                'results' => [
                    'results_found' => $validated['results_found'] ?? 0,
                    'results_saved' => $validated['results_saved'] ?? 0
                ],
                'resource_usage' => [
                    'memory_mb' => $validated['memory_usage_mb'] ?? 0,
                    'cpu_percent' => $validated['cpu_usage_percent'] ?? 0
                ],
                'started_at' => now(),
                'completed_at' => $validated['status'] === 'running' ? null : now(),
                'error_message' => $validated['error_message'] ?? null
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Execution record created successfully',
                'data' => $execution
            ]);
        } catch (\Exception $e) {
            Log::error('Error creating execution record: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to create execution record'
            ], 500);
        }
    }

    /**
     * Update execution record with final status and results
     */
    public function updateExecutionRecord(Request $request, string $execution_id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'status' => 'required|in:running,completed,failed',
                'results_found' => 'required|integer|min:0',
                'results_saved' => 'required|integer|min:0',
                'execution_time_seconds' => 'required|numeric|min:0',
                'memory_usage_mb' => 'required|numeric|min:0',
                'cpu_usage_percent' => 'required|numeric|min:0',
                'error_message' => 'nullable|string|max:1000'
            ]);

            $execution = ContinuousCrawlerExecution::where('execution_id', $execution_id)->first();
            
            if (!$execution) {
                return response()->json([
                    'success' => false,
                    'message' => 'Execution record not found'
                ], 404);
            }

            $execution->update([
                'status' => $validated['status'],
                'results' => [
                    'results_found' => $validated['results_found'],
                    'results_saved' => $validated['results_saved']
                ],
                'resource_usage' => [
                    'memory_mb' => $validated['memory_usage_mb'],
                    'cpu_percent' => $validated['cpu_usage_percent']
                ],
                'completed_at' => $validated['status'] === 'running' ? null : now(),
                'error_message' => $validated['error_message'] ?? null
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Execution record updated successfully',
                'data' => $execution
            ]);
        } catch (\Exception $e) {
            Log::error('Error updating execution record: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update execution record'
            ], 500);
        }
    }

    /**
     * Store execution result
     */
    public function storeExecutionResult(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'execution_id' => 'required|string',
                'status' => 'required|in:completed,failed',
                'targets_processed' => 'required|array',
                'results_found' => 'required|integer|min:0',
                'results_saved' => 'required|integer|min:0',
                'execution_time_seconds' => 'required|numeric|min:0',
                'memory_usage_mb' => 'required|numeric|min:0',
                'cpu_usage_percent' => 'required|numeric|min:0',
                'error_message' => 'nullable|string|max:1000'
            ]);

            ContinuousCrawlerExecution::create([
                'execution_id' => $validated['execution_id'],
                'status' => $validated['status'],
                'targets' => $validated['targets_processed'],
                'results' => [
                    'results_found' => $validated['results_found'],
                    'results_saved' => $validated['results_saved']
                ],
                'resource_usage' => [
                    'memory_mb' => $validated['memory_usage_mb'],
                    'cpu_percent' => $validated['cpu_usage_percent']
                ],
                'started_at' => now()->subSeconds($validated['execution_time_seconds']),
                'completed_at' => now(),
                'error_message' => $validated['error_message'] ?? null
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Execution result stored successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Error storing execution result: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to store execution result'
            ], 500);
        }
    }

    /**
     * Send notification
     */
    public function sendNotification(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'type' => 'required|in:service_failure,execution_failure,resource_warning,configuration_change',
                'title' => 'required|string|max:255',
                'message' => 'required|string|max:1000',
                'metadata' => 'nullable|array'
            ]);

            CrawlerNotification::create([
                'type' => $validated['type'],
                'title' => $validated['title'],
                'message' => $validated['message'],
                'metadata' => $validated['metadata'] ?? []
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Notification sent successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Error sending notification: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to send notification'
            ], 500);
        }
    }

    /**
     * Get executions
     */
    public function getExecutions(Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 20);
            $status = $request->get('status', 'all');
            $dateRange = $request->get('date_range', 'all');
            $search = $request->get('search');

            $query = ContinuousCrawlerExecution::query();

            if ($status !== 'all') {
                $query->where('status', $status);
            }

            if ($dateRange !== 'all') {
                $now = Carbon::now();
                switch ($dateRange) {
                    case 'today':
                        $query->whereDate('started_at', $now->toDateString());
                        break;
                    case 'week':
                        $query->where('started_at', '>=', $now->subWeek());
                        break;
                    case 'month':
                        $query->where('started_at', '>=', $now->subMonth());
                        break;
                    case 'quarter':
                        $query->where('started_at', '>=', $now->subQuarter());
                        break;
                }
            }

            if ($search) {
                $query->where('execution_id', 'like', "%{$search}%");
            }

            $executions = $query->orderBy('started_at', 'desc')
                ->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $executions
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting executions: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to get executions'
            ], 500);
        }
    }

    /**
     * Get notifications
     */
    public function getNotifications(Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 20);
            $type = $request->get('type', 'all');
            $status = $request->get('status', 'all');
            $dateRange = $request->get('date_range', 'all');
            $unreadOnly = $request->get('unread_only', false);

            $query = CrawlerNotification::query();

            if ($type !== 'all') {
                $query->where('type', $type);
            }

            if ($status !== 'all') {
                if ($status === 'read') {
                    $query->where('is_read', true);
                } elseif ($status === 'unread') {
                    $query->where('is_read', false);
                }
            }

            if ($unreadOnly) {
                $query->where('is_read', false);
            }

            if ($dateRange !== 'all') {
                $now = Carbon::now();
                switch ($dateRange) {
                    case 'today':
                        $query->whereDate('created_at', $now->toDateString());
                        break;
                    case 'week':
                        $query->where('created_at', '>=', $now->subWeek());
                        break;
                    case 'month':
                        $query->where('created_at', '>=', $now->subMonth());
                        break;
                }
            }

            $notifications = $query->orderBy('created_at', 'desc')
                ->paginate($perPage);

            $unreadCount = CrawlerNotification::where('is_read', false)->count();

            return response()->json([
                'success' => true,
                'data' => $notifications,
                'unread_count' => $unreadCount
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting notifications: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to get notifications'
            ], 500);
        }
    }

    /**
     * Mark notification as read
     */
    public function markNotificationRead(Request $request, $id): JsonResponse
    {
        try {
            $notification = CrawlerNotification::findOrFail($id);
            $notification->update([
                'is_read' => true,
                'read_at' => now()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Notification marked as read'
            ]);
        } catch (\Exception $e) {
            Log::error('Error marking notification as read: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to mark notification as read'
            ], 500);
        }
    }
}
