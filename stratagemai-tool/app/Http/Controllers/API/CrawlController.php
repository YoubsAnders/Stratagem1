<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CrawlJobService;
use App\Models\Keyword;
use App\Models\Competitor;
use App\Jobs\CrawlJob;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CrawlController extends Controller
{
    protected CrawlJobService $crawlJobService;

    public function __construct(CrawlJobService $crawlJobService)
    {
        $this->crawlJobService = $crawlJobService;
    }

    public function startBatchCrawl(Request $request): JsonResponse
    {
        $request->validate([
            'keyword_ids' => 'array',
            'competitor_ids' => 'array',
            'keyword_ids.*' => 'exists:keywords,id',
            'competitor_ids.*' => 'exists:competitors,id'
        ]);

        $keywordIds = $request->input('keyword_ids', []);
        $competitorIds = $request->input('competitor_ids', []);

        if (empty($keywordIds) && empty($competitorIds)) {
            return response()->json([
                'status' => 'error',
                'message' => 'At least one keyword or competitor is required'
            ], 400);
        }

        // Fetch keywords and competitors
        $keywords = [];
        $competitors = [];

        if (!empty($keywordIds)) {
            $keywords = Keyword::whereIn('id', $keywordIds)->get();
        }

        if (!empty($competitorIds)) {
            $competitors = Competitor::whereIn('id', $competitorIds)->get();
        }

        // Format for API
        $keywordsData = $this->crawlJobService->formatKeywordsForApi($keywords->toArray());
        $competitorsData = $this->crawlJobService->formatCompetitorsForApi($competitors->toArray());

        // Start crawl job via Python API
        $result = $this->crawlJobService->startBatchCrawl($keywordsData, $competitorsData);

        if ($result['status'] === 'success') {
            Log::info('Crawl job started', [
                'python_job_id' => $result['job_id'],
                'keywords_count' => count($keywords),
                'competitors_count' => count($competitors)
            ]);

            return response()->json([
                'status' => 'success',
                'job_id' => $result['job_id'],
                'message' => $result['message'],
                'estimated_time_minutes' => $result['estimated_time_minutes'] ?? $this->estimateCrawlTime(count($keywords), count($competitors)),
                'keywords_count' => count($keywords),
                'competitors_count' => count($competitors)
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => $result['message']
        ], 500);
    }

    public function getJobStatus(string $jobId): JsonResponse
    {
        $result = $this->crawlJobService->getJobStatus($jobId);

        if ($result['status'] === 'success') {
            return response()->json($result);
        }

        return response()->json([
            'status' => 'error',
            'message' => $result['message']
        ], 404);
    }

    public function getJobProgress(string $jobId): JsonResponse
    {
        $result = $this->crawlJobService->getJobProgress($jobId);

        if ($result['status'] === 'success') {
            return response()->json($result);
        }

        return response()->json([
            'status' => 'error',
            'message' => $result['message']
        ], 404);
    }

    public function listJobs(): JsonResponse
    {
        $result = $this->crawlJobService->listJobs();

        if ($result['status'] === 'success') {
            return response()->json($result);
        }

        return response()->json([
            'status' => 'error',
            'message' => $result['message']
        ], 500);
    }

    public function cancelJob(string $jobId): JsonResponse
    {
        $result = $this->crawlJobService->cancelJob($jobId);

        if ($result['status'] === 'success') {
            return response()->json($result);
        }

        return response()->json([
            'status' => 'error',
            'message' => $result['message']
        ], 500);
    }

    public function healthCheck(): JsonResponse
    {
        $isHealthy = $this->crawlJobService->isHealthy();

        return response()->json([
            'status' => $isHealthy ? 'healthy' : 'unhealthy',
            'crawl_api_available' => $isHealthy,
            'timestamp' => now()->toISOString()
        ]);
    }

    public function getResourceStatus(): JsonResponse
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders($this->crawlJobService->getHeaders())
                ->get($this->crawlJobService->getBaseUrl() . '/api/crawl-resources');

            if ($response->successful()) {
                return response()->json($response->json());
            }

            return response()->json([
                'status' => 'error',
                'message' => $response->json('error') ?? 'Failed to get resource status'
            ], 500);

        } catch (\Exception $e) {
            Log::error('Crawl Resource Status Error', ['error' => $e->getMessage()]);
            return response()->json([
                'status' => 'error',
                'message' => 'Error getting resource status: ' . $e->getMessage()
            ], 500);
        }
    }

    public function streamJobUpdates(string $jobId)
    {
        $streamUrl = $this->crawlJobService->getStreamUrl($jobId);
        $headers = $this->crawlJobService->getStreamHeaders();

        // Proxy the SSE stream from Python API
        return response()->stream(function () use ($streamUrl, $headers) {
            $context = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'header' => implode("\r\n", array_map(function($key, $value) {
                        return "$key: $value";
                    }, array_keys($headers), $headers)),
                    'timeout' => 0, // No timeout for streaming
                ]
            ]);

            $stream = fopen($streamUrl, 'r', false, $context);
            if ($stream) {
                while (!feof($stream)) {
                    echo fread($stream, 1024);
                    flush();
                }
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Headers' => 'Cache-Control'
        ]);
    }

    /**
     * Estimate crawl time based on keywords and competitors count
     */
    private function estimateCrawlTime(int $keywordsCount, int $competitorsCount): int
    {
        $totalItems = $keywordsCount + $competitorsCount;
        
        if ($totalItems === 0) {
            return 0;
        }
        
        // Base time: 2 minutes per item
        $baseTime = $totalItems * 2;
        
        // Add overhead for setup and processing
        $overhead = 5;
        
        return $baseTime + $overhead;
    }
}
