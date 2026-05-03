<?php

namespace App\Console\Commands;

use App\Models\Source;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class CheckSourceReachabilityImmediateCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sources:check-reachability-immediate 
                            {--source= : Check only a specific source by ID or name}
                            {--type= : Check only sources of a specific type}
                            {--limit=10 : Limit the number of sources to check}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Immediately check reachability of sources (synchronous, for testing)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🔍 Starting immediate source reachability check...');

        try {
            // Build query
            $query = Source::where('is_active', true);
            
            // Filter by specific source
            if ($sourceFilter = $this->option('source')) {
                $query->where(function ($q) use ($sourceFilter) {
                    $q->where('id', $sourceFilter)
                      ->orWhere('name', 'like', "%{$sourceFilter}%");
                });
            }
            
            // Filter by type
            if ($typeFilter = $this->option('type')) {
                $query->where('type', $typeFilter);
            }
            
            // Limit results
            $limit = (int) $this->option('limit');
            $sources = $query->limit($limit)->get();

            if ($sources->isEmpty()) {
                $this->warn('⚠️  No sources found matching the criteria.');
                return Command::SUCCESS;
            }

            $this->info("📊 Found {$sources->count()} sources to check:");
            $this->newLine();

            // Create table headers
            $headers = ['Name', 'Type', 'URL', 'Status', 'Response Time', 'Error'];
            $rows = [];

            $totalChecked = 0;
            $totalReachable = 0;
            $totalUnreachable = 0;

            foreach ($sources as $source) {
                $this->line("Checking: {$source->name} ({$source->type})");
                
                $result = $this->checkSourceReachability($source);
                
                $rows[] = [
                    $source->name,
                    $source->type,
                    $this->truncateUrl($result['url']),
                    $result['is_reachable'] ? '✅ Reachable' : '❌ Unreachable',
                    $result['response_time'] . 'ms',
                    $result['error_message'] ?? '-'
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
                usleep(200000); // 0.2 second delay
            }

            // Display results table
            $this->newLine();
            $this->table($headers, $rows);

            // Display summary
            $this->newLine();
            $this->info("📈 Summary:");
            $this->line("   Total checked: {$totalChecked}");
            $this->line("   ✅ Reachable: {$totalReachable}");
            $this->line("   ❌ Unreachable: {$totalUnreachable}");
            $this->line("   Success rate: " . round(($totalReachable / $totalChecked) * 100, 1) . "%");

            return Command::SUCCESS;

        } catch (Exception $e) {
            $this->error('❌ Error during reachability check: ' . $e->getMessage());
            Log::error('Error in CheckSourceReachabilityImmediateCommand: ' . $e->getMessage());
            
            return Command::FAILURE;
        }
    }

    /**
     * Check if a specific source is reachable
     */
    private function checkSourceReachability(Source $source): array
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
     * Truncate URL for display
     */
    private function truncateUrl(?string $url): string
    {
        if (!$url) return '-';
        return strlen($url) > 50 ? substr($url, 0, 47) . '...' : $url;
    }

    /**
     * Truncate error message for display
     */
    private function truncateError(?string $error): string
    {
        if (!$error) return '-';
        return strlen($error) > 100 ? substr($error, 0, 97) . '...' : $error;
    }
}
