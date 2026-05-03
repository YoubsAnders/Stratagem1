<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CrawlerStat;
use App\Models\Keyword;
use App\Models\Competitor;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class CrawlerStatsController extends Controller
{
    /**
     * Update or create realtime crawler stats
     */
    public function updateRealtimeStats(Request $request): JsonResponse
    {
        try {
            // Normalize the request data to handle field name differences
            $data = $this->normalizeCrawlerData($request->all());
            
            // Validate the normalized request (Python only sends crawling-related stats)
            $validator = Validator::make($data, [
                // Note: keywords and competitors stats come from Laravel, not Python
                
                'captured' => 'required|array',
                'captured.today' => 'required|integer|min:0',
                'captured.yesterday' => 'required|integer|min:0',
                'captured.this_week' => 'required|integer|min:0',
                'captured.last_week' => 'required|integer|min:0',
                'captured.this_month' => 'required|integer|min:0',
                'captured.last_month' => 'required|integer|min:0',
                'captured.total' => 'required|integer|min:0',
                
                'performance' => 'required|array',
                'performance.web_crawls' => 'required|integer|min:0',
                'performance.successful_web_crawls' => 'required|integer|min:0',
                'performance.failed_web_crawls' => 'required|integer|min:0',
                'performance.web_success_rate' => 'required|numeric|min:0|max:100',
                'performance.rss_items' => 'required|integer|min:0',
                'performance.rss_matches' => 'required|integer|min:0',
                'performance.rss_match_rate' => 'required|numeric|min:0|max:100',
                'performance.continuous_crawls' => 'required|integer|min:0',
                'performance.continuous_success_rate' => 'required|numeric|min:0|max:100',
                
                'crawler_usage' => 'required|array',
                'crawler_usage.web' => 'required|integer|min:0',
                'crawler_usage.playwright' => 'required|integer|min:0',
                'crawler_usage.fallback' => 'required|integer|min:0',
                'crawler_usage.rss' => 'required|integer|min:0',
                
                'rss_feeds' => 'required|array',
                'rss_feeds.active' => 'required|integer|min:0',
                'rss_feeds.unstable' => 'required|integer|min:0',
                'rss_feeds.inactive' => 'required|integer|min:0',
                'rss_feeds.total' => 'required|integer|min:0',
                
                'system' => 'required|array',
                'system.avg_crawl_duration' => 'required|numeric|min:0',
                'system.avg_response_time' => 'required|numeric|min:0',
                'system.concurrent_crawls' => 'required|integer|min:0',
                'system.queue_size' => 'required|integer|min:0',
                
                'errors' => 'required|array',
                'errors.timeout' => 'required|integer|min:0',
                'errors.connection' => 'required|integer|min:0',
                'errors.parsing' => 'required|integer|min:0',
                'errors.rate_limit' => 'required|integer|min:0',
                'errors.total' => 'required|integer|min:0',
                
                'recent_activity' => 'nullable|array',
                'metadata' => 'nullable|array'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $data = $request->all();
            
            // Get keywords and competitors stats from Laravel (not from Python)
            $keywordsStats = $this->getKeywordsStats();
            $competitorsStats = $this->getCompetitorsStats();
            
            // Prepare data for database
            $statsData = [
                'stat_type' => 'realtime',
                'stat_timestamp' => now(),
                
                // Keywords & Competitors (from Laravel)
                'total_keywords' => $keywordsStats['total'],
                'active_keywords' => $keywordsStats['active'],
                'inactive_keywords' => $keywordsStats['inactive'],
                'keywords_due_for_crawling' => $keywordsStats['due_for_crawling'],
                'keywords_pending' => $keywordsStats['pending'],
                'keywords_in_progress' => $keywordsStats['in_progress'],
                'keywords_completed' => $keywordsStats['completed'],
                'keywords_failed' => $keywordsStats['failed'],
                
                'total_competitors' => $competitorsStats['total'],
                'active_competitors' => $competitorsStats['active'],
                'inactive_competitors' => $competitorsStats['inactive'],
                'competitors_due_for_crawling' => $competitorsStats['due_for_crawling'],
                'competitors_pending' => $competitorsStats['pending'],
                'competitors_in_progress' => $competitorsStats['in_progress'],
                'competitors_completed' => $competitorsStats['completed'],
                'competitors_failed' => $competitorsStats['failed'],
                
                // Captured Data
                'captured_today' => $data['captured']['today'],
                'captured_yesterday' => $data['captured']['yesterday'],
                'captured_this_week' => $data['captured']['this_week'],
                'captured_last_week' => $data['captured']['last_week'],
                'captured_this_month' => $data['captured']['this_month'],
                'captured_last_month' => $data['captured']['last_month'],
                'captured_total' => $data['captured']['total'],
                
                // Performance
                'total_web_crawls' => $data['performance']['web_crawls'],
                'successful_web_crawls' => $data['performance']['successful_web_crawls'],
                'failed_web_crawls' => $data['performance']['failed_web_crawls'],
                'web_crawl_success_rate' => $data['performance']['web_success_rate'],
                'total_rss_items' => $data['performance']['rss_items'],
                'total_rss_matches' => $data['performance']['rss_matches'],
                'rss_match_rate' => $data['performance']['rss_match_rate'],
                'total_continuous_crawls' => $data['performance']['continuous_crawls'],
                'continuous_crawl_success_rate' => $data['performance']['continuous_success_rate'],
                
                // Usage Breakdown
                'web_crawler_usage' => $data['crawler_usage']['web'],
                'playwright_crawler_usage' => $data['crawler_usage']['playwright'],
                'fallback_crawler_usage' => $data['crawler_usage']['fallback'],
                'rss_crawler_usage' => $data['crawler_usage']['rss'],
                
                // RSS Feeds
                'rss_feeds_active' => $data['rss_feeds']['active'],
                'rss_feeds_unstable' => $data['rss_feeds']['unstable'],
                'rss_feeds_inactive' => $data['rss_feeds']['inactive'],
                'rss_feeds_total' => $data['rss_feeds']['total'],
                
                // System Performance
                'avg_crawl_duration' => $data['system']['avg_crawl_duration'],
                'avg_response_time' => $data['system']['avg_response_time'],
                'concurrent_crawls' => $data['system']['concurrent_crawls'],
                'queue_size' => $data['system']['queue_size'],
                
                // Errors
                'timeout_errors' => $data['errors']['timeout'],
                'connection_errors' => $data['errors']['connection'],
                'parsing_errors' => $data['errors']['parsing'],
                'rate_limit_hits' => $data['errors']['rate_limit'],
                'total_errors' => $data['errors']['total'],
                
                // JSON fields
                'recent_crawls' => $data['recent_activity']['crawls'] ?? [],
                'recent_errors' => $data['recent_activity']['errors'] ?? [],
                'top_performing_keywords' => $data['recent_activity']['top_keywords'] ?? [],
                'top_performing_competitors' => $data['recent_activity']['top_competitors'] ?? [],
                'crawler_config' => $data['metadata']['crawler_config'] ?? [],
                'system_info' => $data['metadata']['system_info'] ?? [],
                
                'last_updated' => now()
            ];

            // Update or create the stats record
            $stats = CrawlerStat::updateRealtimeStats($statsData);

            Log::info('Crawler stats updated via API', [
                'stats_id' => $stats->id,
                'timestamp' => $stats->stat_timestamp,
                'total_keywords' => $stats->total_keywords,
                'total_competitors' => $stats->total_competitors,
                'captured_today' => $stats->captured_today
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Stats updated successfully',
                'data' => [
                    'id' => $stats->id,
                    'timestamp' => $stats->stat_timestamp,
                    'last_updated' => $stats->last_updated
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to update crawler stats via API', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update stats',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get latest realtime stats
     */
    public function getRealtimeStats(): JsonResponse
    {
        try {
            $stats = CrawlerStat::getLatestRealtimeStats();
            
            if (!$stats) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No stats found'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'data' => $stats->getStatsSummary()
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get realtime stats', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get stats',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get stats for Laravel UI (legacy format)
     */
    public function getLegacyStats(): JsonResponse
    {
        try {
            $stats = CrawlerStat::getLatestRealtimeStats();
            
            if (!$stats) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No stats found'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'data' => [
                    'basic_stats' => $stats->getLegacyStatsFormat(),
                    'crawler_performance' => $stats->getLegacyPerformanceFormat(),
                    'recent_activity' => $stats->recent_crawls ?? []
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get legacy stats', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get stats',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get keywords statistics from Laravel database
     */
    private function getKeywordsStats(): array
    {
        try {
            $total = Keyword::count();
            $active = Keyword::where('is_active', true)->count();
            $inactive = Keyword::where('is_active', false)->count();
            $dueForCrawling = Keyword::where('is_active', true)
                ->where('next_crawl_at', '<=', now())
                ->count();
            
            // Get status breakdown
            $pending = Keyword::where('crawl_status', 'pending')->count();
            $inProgress = Keyword::where('crawl_status', 'in_progress')->count();
            $completed = Keyword::where('crawl_status', 'completed')->count();
            $failed = Keyword::where('crawl_status', 'failed')->count();

            return [
                'total' => $total,
                'active' => $active,
                'inactive' => $inactive,
                'due_for_crawling' => $dueForCrawling,
                'pending' => $pending,
                'in_progress' => $inProgress,
                'completed' => $completed,
                'failed' => $failed
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get keywords stats', ['error' => $e->getMessage()]);
            return [
                'total' => 0, 'active' => 0, 'inactive' => 0, 'due_for_crawling' => 0,
                'pending' => 0, 'in_progress' => 0, 'completed' => 0, 'failed' => 0
            ];
        }
    }

    /**
     * Get competitors statistics from Laravel database
     */
    private function getCompetitorsStats(): array
    {
        try {
            $total = Competitor::count();
            $active = Competitor::where('is_active', true)->count();
            $inactive = Competitor::where('is_active', false)->count();
            $dueForCrawling = Competitor::where('is_active', true)
                ->where('next_crawl_at', '<=', now())
                ->count();
            
            // Get status breakdown
            $pending = Competitor::where('crawl_status', 'pending')->count();
            $inProgress = Competitor::where('crawl_status', 'in_progress')->count();
            $completed = Competitor::where('crawl_status', 'completed')->count();
            $failed = Competitor::where('crawl_status', 'failed')->count();

            return [
                'total' => $total,
                'active' => $active,
                'inactive' => $inactive,
                'due_for_crawling' => $dueForCrawling,
                'pending' => $pending,
                'in_progress' => $inProgress,
                'completed' => $completed,
                'failed' => $failed
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get competitors stats', ['error' => $e->getMessage()]);
            return [
                'total' => 0, 'active' => 0, 'inactive' => 0, 'due_for_crawling' => 0,
                'pending' => 0, 'in_progress' => 0, 'completed' => 0, 'failed' => 0
            ];
        }
    }

    /**
     * Normalize crawler data to handle field name differences
     */
    private function normalizeCrawlerData(array $data): array
    {
        // Handle system_performance -> system mapping
        if (isset($data['system_performance']) && !isset($data['system'])) {
            $data['system'] = $data['system_performance'];
            unset($data['system_performance']);
        }

        // Handle crawler_usage missing rss field
        if (isset($data['crawler_usage']) && !isset($data['crawler_usage']['rss'])) {
            $data['crawler_usage']['rss'] = 0;
        }

        // Handle errors field name differences
        if (isset($data['errors'])) {
            $errors = $data['errors'];
            $normalizedErrors = [
                'timeout' => $errors['timeout_errors'] ?? $errors['timeout'] ?? 0,
                'connection' => $errors['connection_errors'] ?? $errors['connection'] ?? 0,
                'parsing' => $errors['parsing_errors'] ?? $errors['parsing'] ?? 0,
                'rate_limit' => $errors['rate_limit_hits'] ?? $errors['rate_limit'] ?? 0,
                'total' => $errors['total_errors'] ?? $errors['total'] ?? 0,
            ];
            $data['errors'] = $normalizedErrors;
        }

        return $data;
    }
}