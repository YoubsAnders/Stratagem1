<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class CrawlerApiService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected int $cacheDuration;

    public function __construct()
    {
        $this->baseUrl = config('services.crawler_api.url', 'http://localhost:5002');
        $this->apiKey = config('services.crawler_api.key', 'your-secret-api-key-change-this');
        $this->cacheDuration = config('services.crawler_api.cache_duration', 30); // seconds
    }

    protected function getHeaders(): array
    {
        return [
            'X-API-Key' => $this->apiKey,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ];
    }

    public function getOverview(): array
    {
        $cacheKey = 'crawler_overview_' . auth()->id();
        
        return Cache::remember($cacheKey, $this->cacheDuration, function () {
            try {
                $response = Http::timeout(10)
                    ->withHeaders($this->getHeaders())
                    ->get("{$this->baseUrl}/api/overview");

                if ($response->successful()) {
                    return $response->json();
                }

                Log::error('Crawler API Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'url' => "{$this->baseUrl}/api/overview"
                ]);

                return $this->getFallbackData();
            } catch (\Exception $e) {
                Log::error('Crawler API Exception', [
                    'error' => $e->getMessage(),
                    'url' => "{$this->baseUrl}/api/overview"
                ]);
                return $this->getFallbackData();
            }
        });
    }

    public function getCrawlerStats(): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders($this->getHeaders())
                ->get("{$this->baseUrl}/api/crawler-stats");

            return $response->successful() ? $response->json() : ['status' => 'error'];
        } catch (\Exception $e) {
            Log::error('Crawler Stats Error', ['error' => $e->getMessage()]);
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function getRssStats(): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders($this->getHeaders())
                ->get("{$this->baseUrl}/api/rss-stats");

            return $response->successful() ? $response->json() : ['status' => 'error'];
        } catch (\Exception $e) {
            Log::error('RSS Stats Error', ['error' => $e->getMessage()]);
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function getRecentCrawls(): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders($this->getHeaders())
                ->get("{$this->baseUrl}/api/recent-crawls");

            return $response->successful() ? $response->json() : ['status' => 'error'];
        } catch (\Exception $e) {
            Log::error('Recent Crawls Error', ['error' => $e->getMessage()]);
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function testCrawlerSelection(string $domain, string $url = null): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders($this->getHeaders())
                ->post("{$this->baseUrl}/api/crawler-stats/select", [
                    'domain' => $domain,
                    'url' => $url ?: "https://{$domain}",
                    'context' => ['keywords' => ['maritime', 'shipping']]
                ]);

            return $response->successful() ? $response->json() : ['status' => 'error'];
        } catch (\Exception $e) {
            Log::error('Crawler Selection Test Error', ['error' => $e->getMessage()]);
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function getDomainStats(string $domain): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders($this->getHeaders())
                ->get("{$this->baseUrl}/api/crawler-stats/domain/{$domain}");

            return $response->successful() ? $response->json() : ['status' => 'error'];
        } catch (\Exception $e) {
            Log::error('Domain Stats Error', ['error' => $e->getMessage()]);
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function isHealthy(): bool
    {
        try {
            $response = Http::timeout(5)->get("{$this->baseUrl}/api/crawler-stats/health");
            return $response->successful() && $response->json('status') === 'healthy';
        } catch (\Exception $e) {
            return false;
        }
    }

    public function getTopDomains(int $limit = 10): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders($this->getHeaders())
                ->get("{$this->baseUrl}/api/crawler-stats/top-domains", [
                    'limit' => $limit
                ]);

            return $response->successful() ? $response->json() : ['status' => 'error'];
        } catch (\Exception $e) {
            Log::error('Top Domains Error', ['error' => $e->getMessage()]);
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function getRecommendations(string $domain = null): array
    {
        try {
            $url = "{$this->baseUrl}/api/crawler-stats/recommendations";
            if ($domain) {
                $url .= "?domain={$domain}";
            }

            $response = Http::timeout(10)
                ->withHeaders($this->getHeaders())
                ->get($url);

            return $response->successful() ? $response->json() : ['status' => 'error'];
        } catch (\Exception $e) {
            Log::error('Recommendations Error', ['error' => $e->getMessage()]);
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function getDetailedStatistics(): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders($this->getHeaders())
                ->get("{$this->baseUrl}/api/detailed-statistics");

            return $response->successful() ? $response->json() : ['status' => 'error'];
        } catch (\Exception $e) {
            Log::error('Detailed Statistics Error', ['error' => $e->getMessage()]);
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    protected function getFallbackData(): array
    {
        return [
            'status' => 'error',
            'message' => 'Crawler API is currently unavailable',
            'data' => [
                'summary' => [
                    'total_web_crawls' => 0,
                    'total_rss_items' => 0,
                    'total_rss_matches' => 0,
                    'rss_match_rate' => 0
                ],
                'crawler_stats' => [],
                'rss_stats' => [],
                'recent_activity' => [],
                'detailed_statistics' => []
            ]
        ];
    }

    public function clearCache(): void
    {
        $cacheKey = 'crawler_overview_' . auth()->id();
        Cache::forget($cacheKey);
    }

    public function startApiService(): array
    {
        try {
            // Check if service is already running
            if ($this->isHealthy()) {
                return [
                    'status' => 'success',
                    'message' => 'Crawler API service is already running',
                    'already_running' => true
                ];
            }

            // Get the crawler directory path
            $crawlerPath = config('services.crawler_api.crawler_path', '/Users/mbutuhescarter/Code/projects/StratagemAI/stratagem-crawler-v3.1');
            $apiScript = $crawlerPath . '/api/unified_crawler_api.py';
            
            // Check if the script exists
            if (!file_exists($apiScript)) {
                return [
                    'status' => 'error',
                    'message' => 'Crawler API script not found at: ' . $apiScript
                ];
            }

            // Start the service in background
            $command = "cd {$crawlerPath} && python3 api/unified_crawler_api.py > /dev/null 2>&1 &";
            $output = [];
            $returnCode = 0;
            
            exec($command, $output, $returnCode);
            
            if ($returnCode === 0) {
                // Wait a moment for the service to start
                sleep(2);
                
                // Check if it's now healthy
                if ($this->isHealthy()) {
                    return [
                        'status' => 'success',
                        'message' => 'Crawler API service started successfully',
                        'already_running' => false
                    ];
                } else {
                    return [
                        'status' => 'warning',
                        'message' => 'Service started but not responding yet. Please wait a moment and refresh.',
                        'already_running' => false
                    ];
                }
            } else {
                return [
                    'status' => 'error',
                    'message' => 'Failed to start crawler API service. Return code: ' . $returnCode
                ];
            }
            
        } catch (\Exception $e) {
            Log::error('Start API Service Error', ['error' => $e->getMessage()]);
            return [
                'status' => 'error',
                'message' => 'Error starting API service: ' . $e->getMessage()
            ];
        }
    }

    public function stopApiService(): array
    {
        try {
            // Find and kill the crawler API process
            $command = "pkill -f 'python3.*unified_crawler_api.py'";
            $output = [];
            $returnCode = 0;
            
            exec($command, $output, $returnCode);
            
            // Wait a moment for the process to stop
            sleep(1);
            
            // Check if it's stopped
            if (!$this->isHealthy()) {
                return [
                    'status' => 'success',
                    'message' => 'Crawler API service stopped successfully'
                ];
            } else {
                return [
                    'status' => 'warning',
                    'message' => 'Service may still be running. Please check manually.'
                ];
            }
            
        } catch (\Exception $e) {
            Log::error('Stop API Service Error', ['error' => $e->getMessage()]);
            return [
                'status' => 'error',
                'message' => 'Error stopping API service: ' . $e->getMessage()
            ];
        }
    }
}
