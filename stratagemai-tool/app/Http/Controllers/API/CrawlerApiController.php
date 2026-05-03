<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Keyword;
use App\Models\Competitor;
use App\Models\CapturedInformation;
use App\Services\CrawlerApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CrawlerApiController extends Controller
{
    protected $crawlerApiService;

    public function __construct(CrawlerApiService $crawlerApiService)
    {
        $this->crawlerApiService = $crawlerApiService;
    }

    /**
     * Get comprehensive crawler statistics and overview
     * GET /api/v1/crawler/overview
     *
     * @return JsonResponse
     */
    public function getOverview(): JsonResponse
    {
        try {
            $serviceId = auth()->user()->service_id;
            
            // Get basic statistics
            $basicStats = $this->getBasicStats($serviceId);
            
            // Get crawler performance from Python API
            $crawlerPerformance = $this->getCrawlerPerformance();
            
            // Get recent activity
            $recentActivity = $this->getRecentActivity($serviceId);
            
            // Get system health
            $systemHealth = $this->getSystemHealth();

            return response()->json([
                'status' => 'success',
                'data' => [
                    'basic_stats' => $basicStats,
                    'crawler_performance' => $crawlerPerformance,
                    'recent_activity' => $recentActivity,
                    'system_health' => $systemHealth,
                    'last_updated_at' => now()->toISOString(),
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to retrieve crawler overview', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'An internal error occurred while retrieving overview data.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get basic crawler statistics
     * GET /api/v1/crawler/stats
     *
     * @return JsonResponse
     */
    public function getStats(): JsonResponse
    {
        try {
            $serviceId = auth()->user()->service_id;
            if (!$serviceId) {
                return response()->json([
                    'keywords' => ['total' => 0, 'active' => 0, 'due_for_crawling' => 0],
                    'competitors' => ['total' => 0, 'active' => 0, 'due_for_crawling' => 0],
                    'captured_information' => [
                        'total' => 0,
                        'today' => 0,
                        'this_week' => 0,
                        'this_month' => 0,
                        'unprocessed' => 0,
                    ],
                    'last_updated_at' => now()->toISOString(),
                ]);
            }

            $stats = [
                'keywords' => [
                    'total' => Keyword::forService($serviceId)->count(),
                    'active' => Keyword::forService($serviceId)->where('is_active', true)->count(),
                    'due_for_crawling' => Keyword::forService($serviceId)->dueForCrawling()->count(),
                ],
                'competitors' => [
                    'total' => Competitor::forService($serviceId)->count(),
                    'active' => Competitor::forService($serviceId)->where('is_active', true)->count(),
                    'due_for_crawling' => Competitor::forService($serviceId)->dueForCrawling()->count(),
                ],
                'captured_information' => [
                    'total' => CapturedInformation::forService($serviceId)->count(),
                    'today' => CapturedInformation::forService($serviceId)->whereDate('date_captured', today())->count(),
                    'this_week' => CapturedInformation::forService($serviceId)->where('date_captured', '>=', now()->startOfWeek())->count(),
                    'this_month' => CapturedInformation::forService($serviceId)->where('date_captured', '>=', now()->startOfMonth())->count(),
                    'unprocessed' => CapturedInformation::forService($serviceId)->where('is_processed', false)->count(),
                ],
                'last_updated_at' => now()->toISOString(),
            ];

            return response()->json([
                'status' => 'success',
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to retrieve crawler statistics', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'An internal error occurred while retrieving statistics.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get chart data for dashboard
     * GET /api/v1/crawler/charts
     *
     * @return JsonResponse
     */
    public function getChartData(): JsonResponse
    {
        try {
            $serviceId = auth()->user()->service_id;
            if (!$serviceId) {
                return response()->json([
                    'trends' => ['labels' => [], 'data' => []],
                    'sentiment' => ['positive' => 0, 'neutral' => 0, 'negative' => 0],
                    'sources' => [],
                    'keywords' => [],
                    'competitors' => ['labels' => [], 'datasets' => []],
                    'timestamp' => now()->toISOString(),
                ]);
            }

            // Trends data (last 7 days)
            $trendsData = $this->getTrendsData($serviceId);
            
            // Sentiment data
            $sentimentData = $this->getSentimentData($serviceId);
            
            // Top sources data
            $topSources = $this->getTopSources($serviceId);
            
            // Keywords performance
            $keywordsData = $this->getKeywordsData($serviceId);
            
            // Competitors data
            $competitorsData = $this->getCompetitorsData($serviceId);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'trends' => $trendsData,
                    'sentiment' => $sentimentData,
                    'sources' => $topSources,
                    'keywords' => $keywordsData,
                    'competitors' => $competitorsData,
                    'timestamp' => now()->toISOString(),
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to retrieve chart data', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'An internal error occurred while retrieving chart data.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get crawler service health status
     * GET /api/v1/crawler/health
     *
     * @return JsonResponse
     */
    public function getHealth(): JsonResponse
    {
        try {
            $isHealthy = $this->crawlerApiService->isHealthy();
            
            return response()->json([
                'status' => 'success',
                'data' => [
                    'is_healthy' => $isHealthy,
                    'crawler_api_status' => $isHealthy ? 'running' : 'stopped',
                    'last_check' => now()->toISOString(),
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to check crawler health', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to check crawler health.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get basic statistics for a service
     */
    private function getBasicStats($serviceId): array
    {
        if (!$serviceId) {
            return [
                'keywords' => ['total' => 0, 'active' => 0, 'due_for_crawling' => 0],
                'competitors' => ['total' => 0, 'active' => 0, 'due_for_crawling' => 0],
                'captured_today' => 0,
                'captured_week' => 0,
                'captured_month' => 0,
            ];
        }

        return [
            'keywords' => [
                'total' => Keyword::forService($serviceId)->count(),
                'active' => Keyword::forService($serviceId)->where('is_active', true)->count(),
                'due_for_crawling' => Keyword::forService($serviceId)->dueForCrawling()->count(),
            ],
            'competitors' => [
                'total' => Competitor::forService($serviceId)->count(),
                'active' => Competitor::forService($serviceId)->where('is_active', true)->count(),
                'due_for_crawling' => Competitor::forService($serviceId)->dueForCrawling()->count(),
            ],
            'captured_today' => CapturedInformation::forService($serviceId)->whereDate('date_captured', today())->count(),
            'captured_week' => CapturedInformation::forService($serviceId)->where('date_captured', '>=', now()->startOfWeek())->count(),
            'captured_month' => CapturedInformation::forService($serviceId)->where('date_captured', '>=', now()->startOfMonth())->count(),
        ];
    }

    /**
     * Get crawler performance metrics from Python API
     */
    private function getCrawlerPerformance(): array
    {
        try {
            if (!$this->crawlerApiService->isHealthy()) {
                return [
                    'total_web_crawls' => 0,
                    'total_rss_items' => 0,
                    'total_rss_matches' => 0,
                    'rss_match_rate' => 0,
                    'success_rate' => 0,
                    'crawler_usage' => ['web' => 0, 'playwright' => 0, 'fallback' => 0],
                    'rss_feeds' => ['active' => 0, 'unstable' => 0, 'inactive' => 0],
                ];
            }

            $overview = $this->crawlerApiService->getOverview();
            
            if ($overview['status'] === 'success') {
                $data = $overview['data'];
                $summary = $data['summary'] ?? [];
                $crawlerStats = $data['crawler_stats'] ?? [];
                $rssStats = $data['rss_stats'] ?? [];
                
                // Calculate crawler usage distribution
                $globalStats = $crawlerStats['global_stats'] ?? [];
                $totalCrawls = $globalStats['total_crawls'] ?? 0;
                $usageDistribution = $crawlerStats['crawler_usage_distribution'] ?? [];
                
                $crawlerUsage = [
                    'web' => $totalCrawls > 0 ? round(($usageDistribution['web'] ?? 0) * 100, 1) : 0,
                    'playwright' => $totalCrawls > 0 ? round(($usageDistribution['playwright'] ?? 0) * 100, 1) : 0,
                    'fallback' => $totalCrawls > 0 ? round(($usageDistribution['fallback'] ?? 0) * 100, 1) : 0,
                ];
                
                // Calculate RSS feed status
                $feeds = $rssStats['feeds'] ?? [];
                $rssFeedStatus = [
                    'active' => count(array_filter($feeds, fn($feed) => $feed['status'] === 'active')),
                    'unstable' => count(array_filter($feeds, fn($feed) => $feed['status'] === 'unstable')),
                    'inactive' => count(array_filter($feeds, fn($feed) => $feed['status'] === 'inactive')),
                ];
                
                return [
                    'total_web_crawls' => $summary['total_web_crawls'] ?? 0,
                    'total_rss_items' => $summary['total_rss_items'] ?? 0,
                    'total_rss_matches' => $summary['total_rss_matches'] ?? 0,
                    'rss_match_rate' => $summary['rss_match_rate'] ?? 0,
                    'success_rate' => $globalStats['success_rate'] ?? 0,
                    'crawler_usage' => $crawlerUsage,
                    'rss_feeds' => $rssFeedStatus,
                ];
            }
            
            return [
                'total_web_crawls' => 0,
                'total_rss_items' => 0,
                'total_rss_matches' => 0,
                'rss_match_rate' => 0,
                'success_rate' => 0,
                'crawler_usage' => ['web' => 0, 'playwright' => 0, 'fallback' => 0],
                'rss_feeds' => ['active' => 0, 'unstable' => 0, 'inactive' => 0],
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get crawler performance', ['error' => $e->getMessage()]);
            return [
                'total_web_crawls' => 0,
                'total_rss_items' => 0,
                'total_rss_matches' => 0,
                'rss_match_rate' => 0,
                'success_rate' => 0,
                'crawler_usage' => ['web' => 0, 'playwright' => 0, 'fallback' => 0],
                'rss_feeds' => ['active' => 0, 'unstable' => 0, 'inactive' => 0],
            ];
        }
    }

    /**
     * Get recent activity
     */
    private function getRecentActivity($serviceId): array
    {
        try {
            $recentCaptures = CapturedInformation::forService($serviceId)
                ->orderBy('date_captured', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($capture) {
                    return [
                        'id' => $capture->id,
                        'title' => $capture->title,
                        'source' => $capture->source,
                        'date_captured' => $capture->date_captured,
                        'type' => $capture->monitorable_type === Keyword::class ? 'keyword' : 'competitor',
                    ];
                });

            return $recentCaptures->toArray();
        } catch (\Exception $e) {
            Log::error('Failed to get recent activity', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Get system health status
     */
    private function getSystemHealth(): array
    {
        try {
            $isHealthy = $this->crawlerApiService->isHealthy();
            
            return [
                'crawler_api_status' => $isHealthy ? 'running' : 'stopped',
                'is_healthy' => $isHealthy,
                'last_check' => now()->toISOString(),
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get system health', ['error' => $e->getMessage()]);
            return [
                'crawler_api_status' => 'unknown',
                'is_healthy' => false,
                'last_check' => now()->toISOString(),
            ];
        }
    }

    /**
     * Get trends data for the last 7 days
     */
    private function getTrendsData($serviceId): array
    {
        $data = CapturedInformation::selectRaw('DATE(date_captured) as date, COUNT(*) as count')
            ->forService($serviceId)
            ->where('date_captured', '>=', now()->subDays(7))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $labels = [];
        $counts = [];
        
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $dayName = now()->subDays($i)->format('D');
            
            $labels[] = $dayName;
            $counts[] = $data->where('date', $date)->first()->count ?? 0;
        }

        return [
            'labels' => $labels,
            'data' => $counts,
        ];
    }

    /**
     * Get sentiment distribution data
     */
    private function getSentimentData($serviceId): array
    {
        $sentiments = CapturedInformation::selectRaw('sentiment, COUNT(*) as count')
            ->forService($serviceId)
            ->whereNotNull('sentiment')
            ->where('date_captured', '>=', now()->subDays(30))
            ->groupBy('sentiment')
            ->get()
            ->pluck('count', 'sentiment')
            ->toArray();

        return [
            'positive' => $sentiments['positive'] ?? 0,
            'neutral' => $sentiments['neutral'] ?? 0,
            'negative' => $sentiments['negative'] ?? 0,
        ];
    }

    /**
     * Get top sources data
     */
    private function getTopSources($serviceId): array
    {
        return CapturedInformation::selectRaw('source, COUNT(*) as count')
            ->forService($serviceId)
            ->where('date_captured', '>=', now()->subDays(7))
            ->groupBy('source')
            ->orderBy('count', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                return [
                    'source' => $item->source,
                    'count' => $item->count,
                ];
            })
            ->toArray();
    }

    /**
     * Get keywords performance data
     */
    private function getKeywordsData($serviceId): array
    {
        return CapturedInformation::selectRaw('keywords.phrase, COUNT(*) as count')
            ->join('keywords', 'captured_information.keyword_id', '=', 'keywords.id')
            ->where('captured_information.service_id', $serviceId)
            ->where('captured_information.date_captured', '>=', now()->subDays(30))
            ->groupBy('keywords.phrase')
            ->orderBy('count', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                return [
                    'keyword' => $item->phrase,
                    'count' => $item->count,
                ];
            })
            ->toArray();
    }

    /**
     * Get competitors data
     */
    private function getCompetitorsData($serviceId): array
    {
        // Get competitor mentions over the last 4 weeks
        $competitors = Competitor::forService($serviceId)->where('is_active', true)->limit(3)->get();
        
        $data = [];
        foreach ($competitors as $competitor) {
            $weeklyData = [];
            for ($i = 3; $i >= 0; $i--) {
                $weekStart = now()->subWeeks($i)->startOfWeek();
                $weekEnd = now()->subWeeks($i)->endOfWeek();
                
                $count = CapturedInformation::where('monitorable_type', Competitor::class)
                    ->where('monitorable_id', $competitor->id)
                    ->forService($serviceId)
                    ->whereBetween('date_captured', [$weekStart, $weekEnd])
                    ->count();
                
                $weeklyData[] = $count;
            }
            
            $data[] = [
                'name' => $competitor->name,
                'data' => $weeklyData,
            ];
        }

        return [
            'labels' => ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
            'datasets' => $data,
        ];
    }
}
