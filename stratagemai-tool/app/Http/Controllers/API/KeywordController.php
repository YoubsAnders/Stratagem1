<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Keyword;
use App\Models\Category; // Ensure Category is imported
use App\Models\Source;   // Ensure Source is imported for detailed source data
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request; // Import Request class
use App\Traits\ReachableSourceFilter; // Import trait for filtering reachable sources

class KeywordController extends Controller
{
    use ReachableSourceFilter; // Use trait for filtering reachable sources

    /**
     * Display a listing of keywords that are due for crawling with their configurations.
     * GET /api/keywords
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            // Get the limit parameter from the request, default to null if not provided
            $limit = $request->query('limit');

            // Fetch lookup data once for efficient mapping
            $sourcePreferenceMap = \App\Models\SourcePreference::pluck('source_name', 'id')->toArray(); // Using source_name
            $sourceExclusionMap = \App\Models\SourceExclusion::pluck('name', 'id')->toArray(); // Using name

            // Eager load 'category' and its 'sources', and also the keyword's 'sources'
            $query = Keyword::with(['category.sources', 'sources'])
                ->dueForCrawling() // Now using the 'dueForCrawling()' scope
                ->select([
                    'id',
                    'phrase',
                    'category_id',
                    'service_id',
                    'fetch_frequency',
                    'custom_frequency_hours',
                    'last_crawled_at'    // Include last_crawled_at for context
                ]);

            // Apply limit if provided and is a valid integer
            if ($limit !== null && is_numeric($limit) && (int)$limit > 0) {
                $query->limit((int)$limit);
            }

            $keywords = $query->get();
            
            // Hide the unwanted fields from all keywords
            $keywords->each(function ($keyword) {
                $keyword->setHidden(['geographic_focus', 'languages']);
            });
            
            // Log source reachability statistics before filtering
            $totalCategorySources = $keywords->sum(function ($keyword) {
                return $keyword->category ? $keyword->category->sources->count() : 0;
            });
            $totalDirectSources = $keywords->sum(function ($keyword) {
                return $keyword->sources->count();
            });

            $keywords = $keywords->map(function ($keyword) use ($sourcePreferenceMap, $sourceExclusionMap) {
                    $priority = $this->calculateCrawlPriority($keyword);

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

                    // Map category data, including its associated sources, similar to CompetitorController
                    $categoryData = null;
                    if ($keyword->category) {
                        // Filter category sources to only include reachable ones (but don't add metadata to API response)
                        $reachableCategorySources = $this->filterReachableSources($keyword->category->sources);
                        
                        $categoryData = [
                            'id' => $keyword->category->id,
                            'name' => $keyword->category->name,
                            'sources' => $reachableCategorySources->map($mapSourceDetails)->toArray(),
                        ];
                    }

                    return [
                        'id' => $keyword->id,
                        'phrase' => $keyword->phrase,
                        'category' => $categoryData, // Now includes category details and its sources
                        'service_id' => $keyword->service_id,
                        'fetch_frequency' => $keyword->fetch_frequency,
                        'custom_frequency_hours' => $keyword->custom_frequency_hours,
                        'sources' => $this->filterReachableSources($keyword->sources)->map($mapSourceDetails)->toArray(), // Keyword's direct sources (filtered but no metadata)
                        'last_crawled_at' => $keyword->last_crawled_at ? $keyword->last_crawled_at->toISOString() : null,
                        'next_crawl_at' => $keyword->next_crawl_at ? $keyword->next_crawl_at->toISOString() : null,
                        'is_overdue' => $keyword->last_crawled_at && $keyword->next_crawl_at && $keyword->next_crawl_at->isPast(),
                        'crawl_priority' => $priority,
                        'priority_weight' => $this->getPriorityWeight($priority),
                        // Language and geographic data for crawler consumption
                        'language_codes' => $keyword->language_codes,
                        'country_codes' => $keyword->country_codes,
                        'primary_language_code' => $keyword->primary_language_code,
                        'primary_country_code' => $keyword->primary_country_code,
                    ];
                })
                ->sortBy('priority_weight')
                ->values();
            
            // Log source reachability filtering results
            $filteredCategorySources = $keywords->sum(function ($keyword) {
                return isset($keyword['category']['sources']) ? count($keyword['category']['sources']) : 0;
            });
            $filteredDirectSources = $keywords->sum(function ($keyword) {
                return count($keyword['sources']);
            });
            
            $this->logSourceFiltering('keywords', [
                'total_category_sources' => $totalCategorySources,
                'filtered_category_sources' => $filteredCategorySources,
                'total_direct_sources' => $totalDirectSources,
                'filtered_direct_sources' => $filteredDirectSources,
                'filtered_sources' => $filteredCategorySources + $filteredDirectSources,
            ], $totalCategorySources + $totalDirectSources);

            return response()->json([
                'data' => $keywords,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to retrieve keyword configurations', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'An internal error occurred while retrieving keywords.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Calculate crawl priority based on various factors
     * Higher priority means it should be crawled sooner
     *
     * @param Keyword $keyword
     * @return string
     */
    private function calculateCrawlPriority(Keyword $keyword): string
    {
        $now = now();
        $nextCrawlTime = $keyword->next_crawl_at;

        // Never crawled gets highest priority
        if (!$keyword->last_crawled_at) {
            return 'urgent';
        }

        // Calculate how overdue this keyword is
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
     *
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
