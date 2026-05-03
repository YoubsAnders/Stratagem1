<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Competitor;
use App\Models\Category; // Ensure Category is imported
use App\Models\Source;   // Ensure Source is imported for detailed source data
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request; // Import Request class
use App\Traits\ReachableSourceFilter; // Import trait for filtering reachable sources

class CompetitorController extends Controller
{
    use ReachableSourceFilter; // Use trait for filtering reachable sources

    /**
     * Display a listing of competitors that are due for crawling with their configurations.
     * GET /api/competitors
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            // Get the limit parameter from the request, default to null if not provided
            $limit = $request->query('limit');

            // Eager load 'category' and its 'sources', and also the competitor's 'sources'
            $query = Competitor::with(['category.sources', 'sources'])
                ->dueForCrawling() // Now using the 'dueForCrawling()' scope
                ->select([
                    'id',
                    'name',
                    'website',
                    'category_id',
                    'service_id',
                    'fetch_frequency',
                    'custom_frequency_hours',
                    'social_media_handles',
                    'key_products_services',
                    'industry',
                    'track_financial_info',
                    'key_personnel',
                    'last_crawled_at'    // Include last_crawled_at for context
                ]);

            // Apply limit if provided and is a valid integer
            if ($limit !== null && is_numeric($limit) && (int)$limit > 0) {
                $query->limit((int)$limit);
            }

            $competitors = $query->get();
            
            // Log source reachability statistics before filtering
            $totalCategorySources = $competitors->sum(function ($competitor) {
                return $competitor->category ? $competitor->category->sources->count() : 0;
            });
            $totalDirectSources = $competitors->sum(function ($competitor) {
                return $competitor->sources->count();
            });

            $competitors = $competitors->map(function ($competitor) {
                    $priority = $this->calculateCrawlPriority($competitor);

                    // Helper function to map source details with all necessary fields
                    $mapSourceDetails = function ($source) {
                        return [
                            'id' => $source->id,
                            'name' => $source->name,
                            'type' => $source->type,
                            'base_url' => $source->base_url,
                            'endpoint_path' => $source->endpoint_path,
                            'api_key' => $source->api_key ?? null,
                            'auth_header' => $source->auth_header ?? [],
                            'max_results_per_source' => $source->max_results_per_source,
                            'enable_javascript_rendering' => (bool) $source->enable_javascript_rendering,
                            'target_elements_css_selectors' => $source->target_elements_css_selectors,
                            'user_agent_pool' => $source->user_agent_pool ?? [],
                            'proxy_config' => $source->proxy_config ?? [],
                            'crawl_depth_links' => $source->crawl_depth_links,
                            'include_url_patterns' => $source->include_url_patterns,
                            'exclude_url_patterns' => $source->exclude_url_patterns,
                            'rate_limit_ms' => $source->rate_limit_ms,
                            'timeout_seconds' => $source->timeout_seconds,
                            'is_active' => (bool) $source->is_active,
                        ];
                    };

                    // Map category data, including its associated sources, similar to KeywordController
                    $categoryData = null;
                    if ($competitor->category) {
                        // Filter category sources to only include reachable ones (but don't add metadata to API response)
                        $reachableCategorySources = $this->filterReachableSources($competitor->category->sources);
                        
                        $categoryData = [
                            'id' => $competitor->category->id,
                            'name' => $competitor->category->name,
                            'sources' => $reachableCategorySources->map($mapSourceDetails)->toArray(),
                        ];
                    }

                    return [
                        'id' => $competitor->id,
                        'name' => $competitor->name,
                        'website' => $competitor->website,
                        'category' => $categoryData, // Now includes category details and its sources
                        'service_id' => $competitor->service_id,
                        'fetch_frequency' => $competitor->fetch_frequency,
                        'custom_frequency_hours' => $competitor->custom_frequency_hours,
                        'social_media_handles' => $competitor->social_media_handles,
                        'key_products_services' => $this->ensureArrayFormat($competitor->key_products_services),
                        'industry' => $competitor->industry,
                        'track_financial_info' => (bool) $competitor->track_financial_info, // Cast to boolean
                        'key_personnel' => $this->ensureArrayFormat($competitor->key_personnel),
                        'social_platforms' => $competitor->social_platforms, // This is a mutator, correctly used
                        'sources' => $this->filterReachableSources($competitor->sources)->map($mapSourceDetails)->toArray(), // Competitor's direct sources (filtered but no metadata)
                        'last_crawled_at' => $competitor->last_crawled_at ? $competitor->last_crawled_at->toISOString() : null,
                        'next_crawl_at' => $competitor->next_crawl_at ? $competitor->next_crawl_at->toISOString() : null,
                        'is_overdue' => $competitor->last_crawled_at && $competitor->next_crawl_at && $competitor->next_crawl_at->isPast(),
                        'crawl_priority' => $priority,
                        'priority_weight' => $this->getPriorityWeight($priority),
                    ];
                })
                ->sortBy('priority_weight')
                ->values();
            
            // Log source reachability filtering results
            $filteredCategorySources = $competitors->sum(function ($competitor) {
                return isset($competitor['category']['sources']) ? count($competitor['category']['sources']) : 0;
            });
            $filteredDirectSources = $competitors->sum(function ($competitor) {
                return count($competitor['sources']);
            });
            
            $this->logSourceFiltering('competitors', [
                'total_category_sources' => $totalCategorySources,
                'filtered_category_sources' => $filteredCategorySources,
                'total_direct_sources' => $totalDirectSources,
                'filtered_direct_sources' => $filteredDirectSources,
                'filtered_sources' => $filteredCategorySources + $filteredDirectSources,
            ], $totalCategorySources + $totalDirectSources);

            return response()->json([
                'data' => $competitors,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to retrieve competitor configurations', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'An internal error occurred while retrieving competitors.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Ensure data is in the correct array format for the crawler
     * This prevents the character splitting bug we experienced
     */
    private function ensureArrayFormat($value)
    {
        if (is_array($value)) {
            // Filter out any non-string values and empty strings
            return array_values(array_filter($value, function($item) {
                return is_string($item) && strlen(trim($item)) > 0;
            }));
        }
        
        if (is_string($value) && !empty(trim($value))) {
            // Convert string to array, assuming newline separation
            return array_filter(array_map('trim', explode("\n", $value)));
        }
        
        return [];
    }

    /**
     * Calculate crawl priority based on various factors
     * Higher priority means it should be crawled sooner
     * @param Competitor $competitor
     * @return string
     */
    private function calculateCrawlPriority(Competitor $competitor): string
    {
        $now = now();
        $nextCrawlTime = $competitor->next_crawl_at;

        // Never crawled gets highest priority
        if (!$competitor->last_crawled_at) {
            return 'urgent';
        }

        // Calculate how overdue this competitor is
        // diffInHours with false as second argument calculates difference from $now to $nextCrawlTime
        // A positive result means $nextCrawlTime is in the future, negative means it's in the past (overdue)
        $overdueHours = $now->diffInHours($nextCrawlTime, false);

        // Priority based on how overdue it is
        if ($overdueHours <= -24) { // More than 24 hours overdue (negative value)
            return 'urgent';
        } elseif ($overdueHours <= -12) { // 12-24 hours overdue
            return 'high';
        } elseif ($overdueHours <= -1) { // 1-12 hours overdue
            return 'medium';
        } else {
            return 'low';     // Not overdue or barely overdue (within the next hour or already passed by less than an hour)
        }
    }

    /**
     * Get numeric weight for priority sorting
     * Lower numbers = higher priority (will be sorted first)
     * @param string $priority
     * @return int
     */
    private function getPriorityWeight(string $priority): int
    {
        return match ($priority) {
            'urgent' => 1,
            'high' => 2,
            'medium' => 3,
            'low' => 4,
            default => 5,
        };
    }
}
