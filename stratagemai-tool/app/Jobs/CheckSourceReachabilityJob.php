<?php

namespace App\Jobs;

use App\Models\Source;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class CheckSourceReachabilityJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     */
    public $backoff = 60;

    /**
     * The source to check (optional, if null checks all sources)
     */
    private $sourceToCheck;

    /**
     * Create a new job instance.
     */
    public function __construct(?Source $source = null)
    {
        $this->sourceToCheck = $source;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('Starting source reachability check job');

        // If a specific source is provided, check only that source
        if ($this->sourceToCheck) {
            Log::info("Checking specific source: {$this->sourceToCheck->name}");
            $this->checkSourceReachability($this->sourceToCheck);
            return;
        }

        // Get all active sources that haven't been checked in the last 30 minutes
        // or sources that have never been checked
        $sources = Source::where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('last_reachability_check')
                    ->orWhere('last_reachability_check', '<=', now()->subMinutes(30));
            })
            ->get();

        Log::info("Found {$sources->count()} sources to check for reachability");

        foreach ($sources as $source) {
            try {
                $this->checkSourceReachability($source);
                
                // Add a small delay between checks to avoid overwhelming servers
                usleep(100000); // 0.1 second delay
                
            } catch (Exception $e) {
                Log::error("Error checking source {$source->name}: " . $e->getMessage());
                
                // Mark source as unreachable due to error
                $source->update([
                    'is_reachable' => false,
                    'last_reachability_check' => now(),
                    'reachability_error' => 'Error during reachability check: ' . $e->getMessage()
                ]);
            }
        }

        Log::info('Source reachability check job completed');
    }

    /**
     * Check if a specific source is reachable
     */
    private function checkSourceReachability(Source $source): void
    {
        $startTime = microtime(true);
        $isReachable = false;
        $errorMessage = null;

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
                    $errorMessage = "HTTP {$response->status()}: {$response->body()}";
                }
            }

        } catch (Exception $e) {
            $isReachable = false;
            $errorMessage = $e->getMessage();
        }

        $responseTime = round((microtime(true) - $startTime) * 1000, 2);

        // Update the source record
        $source->update([
            'is_reachable' => $isReachable,
            'last_reachability_check' => now(),
            'reachability_error' => $errorMessage
        ]);

        $status = $isReachable ? 'reachable' : 'unreachable';
        Log::info("Source {$source->name} is {$status} (response time: {$responseTime}ms)", [
            'source_id' => $source->id,
            'source_name' => $source->name,
            'is_reachable' => $isReachable,
            'response_time_ms' => $responseTime,
            'error_message' => $errorMessage
        ]);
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
     * Handle a job failure.
     */
    public function failed(Exception $exception): void
    {
        Log::error('Source reachability check job failed: ' . $exception->getMessage(), [
            'exception' => $exception,
            'trace' => $exception->getTraceAsString()
        ]);
    }
}
