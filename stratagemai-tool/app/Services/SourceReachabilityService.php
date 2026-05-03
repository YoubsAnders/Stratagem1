<?php

namespace App\Services;

use App\Models\Source;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class SourceReachabilityService
{
    /**
     * Check reachability of a single source
     */
    public function checkSource(Source $source): array
    {
        $startTime = microtime(true);
        $isReachable = false;
        $errorMessage = null;
        $checkUrl = null;

        try {
            // Determine the URL to check based on source type
            $checkUrl = $this->getCheckUrl($source);
            
            if (!$checkUrl) {
                $errorMessage = 'Unable to determine check URL for source type: ' . $source->type;
                $isReachable = false;
            } else {
                // Perform the reachability check
                $response = Http::timeout($source->timeout_seconds ?? 30)
                    ->withHeaders($this->getRequestHeaders($source))
                    ->get($checkUrl);

                $isReachable = $response->successful();
                
                if (!$isReachable) {
                    $errorMessage = "HTTP {$response->status()}: " . $this->truncateError($response->body());
                }
            }

        } catch (Exception $e) {
            $isReachable = false;
            $errorMessage = $e->getMessage();
        }

        $responseTime = round((microtime(true) - $startTime) * 1000, 2);

        return [
            'is_reachable' => $isReachable,
            'response_time' => $responseTime,
            'error_message' => $errorMessage,
            'url' => $checkUrl
        ];
    }

    /**
     * Check reachability of multiple sources
     */
    public function checkMultipleSources(array $sources): array
    {
        $results = [];
        $totalChecked = 0;
        $totalReachable = 0;
        $totalUnreachable = 0;

        foreach ($sources as $source) {
            $result = $this->checkSource($source);
            $results[] = [
                'source' => $source,
                'result' => $result
            ];

            if ($result['is_reachable']) {
                $totalReachable++;
            } else {
                $totalUnreachable++;
            }
            $totalChecked++;

            // Update the source record
            $source->update([
                'is_reachable' => $result['is_reachable'],
                'last_reachability_check' => now(),
                'reachability_error' => $result['error_message']
            ]);

            // Small delay to avoid overwhelming servers
            usleep(100000); // 0.1 second delay
        }

        return [
            'results' => $results,
            'summary' => [
                'total_checked' => $totalChecked,
                'total_reachable' => $totalReachable,
                'total_unreachable' => $totalUnreachable,
                'success_rate' => $totalChecked > 0 ? round(($totalReachable / $totalChecked) * 100, 1) : 0
            ]
        ];
    }

    /**
     * Check reachability of sources by type
     */
    public function checkSourcesByType(string $type, int $limit = 50): array
    {
        $sources = Source::where('is_active', true)
            ->where('type', $type)
            ->limit($limit)
            ->get();

        return $this->checkMultipleSources($sources->all());
    }

    /**
     * Check reachability of sources that haven't been checked recently
     */
    public function checkStaleSources(int $minutesThreshold = 30, int $limit = 100): array
    {
        $sources = Source::where('is_active', true)
            ->where(function ($query) use ($minutesThreshold) {
                $query->whereNull('last_reachability_check')
                    ->orWhere('last_reachability_check', '<=', now()->subMinutes($minutesThreshold));
            })
            ->limit($limit)
            ->get();

        return $this->checkMultipleSources($sources->all());
    }

    /**
     * Get sources that are currently unreachable
     */
    public function getUnreachableSources(): \Illuminate\Database\Eloquent\Collection
    {
        return Source::where('is_active', true)
            ->where('is_reachable', false)
            ->orderBy('last_reachability_check', 'desc')
            ->get();
    }

    /**
     * Get sources that are currently reachable
     */
    public function getReachableSources(): \Illuminate\Database\Eloquent\Collection
    {
        return Source::where('is_active', true)
            ->where('is_reachable', true)
            ->orderBy('last_reachability_check', 'desc')
            ->get();
    }

    /**
     * Get sources that haven't been checked recently
     */
    public function getStaleSources(int $minutesThreshold = 30): \Illuminate\Database\Eloquent\Collection
    {
        return Source::where('is_active', true)
            ->where(function ($query) use ($minutesThreshold) {
                $query->whereNull('last_reachability_check')
                    ->orWhere('last_reachability_check', '<=', now()->subMinutes($minutesThreshold));
            })
            ->orderBy('last_reachability_check', 'asc')
            ->get();
    }

    /**
     * Get reachability statistics
     */
    public function getReachabilityStats(): array
    {
        $totalSources = Source::where('is_active', true)->count();
        $reachableSources = Source::where('is_active', true)->where('is_reachable', true)->count();
        $unreachableSources = Source::where('is_active', true)->where('is_reachable', false)->count();
        $uncheckedSources = Source::where('is_active', true)->whereNull('last_reachability_check')->count();

        $lastChecked = Source::where('is_active', true)
            ->whereNotNull('last_reachability_check')
            ->orderBy('last_reachability_check', 'desc')
            ->value('last_reachability_check');

        return [
            'total_sources' => $totalSources,
            'reachable_sources' => $reachableSources,
            'unreachable_sources' => $unreachableSources,
            'unchecked_sources' => $uncheckedSources,
            'success_rate' => $totalSources > 0 ? round(($reachableSources / $totalSources) * 100, 1) : 0,
            'last_check_time' => $lastChecked,
            'health_status' => $this->getHealthStatus($reachableSources, $totalSources)
        ];
    }

    /**
     * Get the URL to check for reachability based on source type
     */
    private function getCheckUrl(Source $source): ?string
    {
        switch ($source->type) {
            case 'web_scrape':
                return $source->base_url;
                
            case 'rss_feed':
                if ($source->base_url && $source->endpoint_path) {
                    return rtrim($source->base_url, '/') . '/' . ltrim($source->endpoint_path, '/');
                }
                return $source->base_url;
                
            case 'news_api':
            case 'social_media_api':
            case 'api_integration':
                if ($source->base_url && $source->endpoint_path) {
                    return rtrim($source->base_url, '/') . '/' . ltrim($source->endpoint_path, '/');
                }
                return $source->base_url;
                
            case 'document_monitor':
                return $source->base_url;
                
            default:
                return $source->base_url;
        }
    }

    /**
     * Get request headers for the reachability check
     */
    private function getRequestHeaders(Source $source): array
    {
        $headers = [
            'User-Agent' => 'StratagemAI-SourceChecker/1.0',
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language' => 'en-US,en;q=0.5',
            'Accept-Encoding' => 'gzip, deflate',
            'Connection' => 'keep-alive',
            'Upgrade-Insecure-Requests' => '1',
        ];

        // Add API key if present
        if ($source->api_key) {
            if ($source->auth_header && is_array($source->auth_header)) {
                $headers = array_merge($headers, $source->auth_header);
            } else {
                // Default API key header
                $headers['X-API-Key'] = $source->api_key;
            }
        }

        return $headers;
    }

    /**
     * Truncate error message for storage
     */
    private function truncateError(?string $error): string
    {
        if (!$error) return '';
        return strlen($error) > 500 ? substr($error, 0, 497) . '...' : $error;
    }

    /**
     * Get health status based on reachability
     */
    private function getHealthStatus(int $reachable, int $total): string
    {
        if ($total === 0) return 'unknown';
        
        $percentage = ($reachable / $total) * 100;
        
        if ($percentage >= 90) return 'excellent';
        if ($percentage >= 75) return 'good';
        if ($percentage >= 50) return 'fair';
        if ($percentage >= 25) return 'poor';
        return 'critical';
    }
}
