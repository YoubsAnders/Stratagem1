<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\CapturedInformation;

class TestIndexPerformance extends Command
{
    protected $signature = 'db:test-index-performance {--before-optimization : Test performance before optimization}';
    protected $description = 'Test query performance on captured_information table';

    public function handle()
    {
        $this->info('🔍 Testing Captured Information Index Performance');
        $this->info('================================================');
        
        $beforeOptimization = $this->option('before-optimization');
        $testSuffix = $beforeOptimization ? ' (BEFORE)' : ' (AFTER)';
        
        // Check if we have any captured information data
        $capturedCount = CapturedInformation::count();
        if ($capturedCount === 0) {
            $this->warn('No captured information data found for testing.');
            $this->info('Creating sample test data...');
            
            if ($this->createTestData()) {
                $this->info('✅ Test data created successfully');
                $capturedCount = CapturedInformation::count();
            } else {
                $this->error('❌ Failed to create test data');
                return 1;
            }
        }
        
        $this->info("Found {$capturedCount} captured information records");
        
        // Get service ID for testing
        $serviceId = $this->getTestServiceId();
        if (!$serviceId) {
            $this->error('No service found for testing');
            return 1;
        }
        
        $this->info("Testing with Service ID: {$serviceId}");
        $this->info("Test Type: {$testSuffix}");
        $this->newLine();
        
        // Test different query patterns
        $tests = [
            'Dashboard Summary Query' => [$this, 'testDashboardSummary'],
            'Sentiment Distribution' => [$this, 'testSentimentDistribution'],
            'Source Analysis' => [$this, 'testSourceAnalysis'],
            'Recent Captures' => [$this, 'testRecentCaptures'],
            'Word Bubble (JSONB)' => [$this, 'testWordBubble'],
            'Polymorphic Lookup' => [$this, 'testPolymorphicLookup'],
            'Content Hash Lookup' => [$this, 'testContentHashLookup'],
            'Geographic Analysis' => [$this, 'testGeographicAnalysis'],
            'Full Text Search' => [$this, 'testFullTextSearch'],
            'Sentiment Score Analysis' => [$this, 'testSentimentScore'],
        ];
        
        $results = [];
        
        foreach ($tests as $testName => $testMethod) {
            $this->info("Testing: {$testName}");
            
            try {
                $result = $this->measureQueryPerformance($testMethod, $serviceId);
                $results[$testName] = $result;
                
                $this->line("  ⏱️  Execution Time: {$result['execution_time']}ms");
                $this->line("  📊 Rows Returned: {$result['rows_returned']}");
                $this->line("  💾 Memory Usage: {$result['memory_usage']}MB");
                
                if (isset($result['explain'])) {
                    $this->line("  🔍 Query Plan: {$result['explain']}");
                }
                
            } catch (\Exception $e) {
                $this->error("  ❌ Test failed: {$e->getMessage()}");
                $results[$testName] = ['error' => $e->getMessage()];
            }
            
            $this->newLine();
        }
        
        // Save results to file
        $this->saveResults($results, $beforeOptimization);
        
        // Display summary
        $this->displaySummary($results, $testSuffix);
        
        return 0;
    }
    
    private function getTestServiceId()
    {
        // Get a service that has captured information
        return DB::table('captured_information')
            ->select('service_id')
            ->whereNotNull('service_id')
            ->groupBy('service_id')
            ->orderByRaw('COUNT(*) DESC')
            ->first()?->service_id;
    }
    
    private function createTestData(): bool
    {
        try {
            $this->info('🎯 Using dedicated test data creation command...');
            
            // Run the dedicated CreateTestCapturedInformation command
            $exitCode = $this->call('db:create-test-captured-info', [
                '--count' => 10000,
                '--no-interaction' => true
            ]);
            
            return $exitCode === 0;
        } catch (\Exception $e) {
            $this->error("Failed to create test data: {$e->getMessage()}");
            return false;
        }
    }

    private function measureQueryPerformance(callable $testMethod, $serviceId): array
    {
        $memoryBefore = memory_get_usage(true);
        $startTime = microtime(true);
        
        // Enable query explanation
        DB::enableQueryLog();
        
        $result = call_user_func($testMethod, $serviceId);
        
        $endTime = microtime(true);
        $memoryAfter = memory_get_usage(true);
        
        $executionTime = round(($endTime - $startTime) * 1000, 2);
        $memoryUsage = round(($memoryAfter - $memoryBefore) / 1024 / 1024, 2);
        
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        
        // Get the last query and explain it
        $explain = null;
        if (!empty($queries)) {
            $lastQuery = end($queries);
            try {
                $explainResult = DB::select("EXPLAIN (FORMAT JSON) " . $lastQuery['query'], $lastQuery['bindings']);
                $planInfo = json_decode($explainResult[0]->{'QUERY PLAN'}, true);
                $explain = $this->extractPlanInfo($planInfo[0]['Plan']);
            } catch (\Exception $e) {
                $explain = 'Could not generate plan';
            }
        }
        
        return [
            'execution_time' => $executionTime,
            'rows_returned' => is_countable($result) ? count($result) : (is_object($result) ? 1 : 0),
            'memory_usage' => $memoryUsage,
            'explain' => $explain,
            'query_count' => count($queries),
        ];
    }
    
    private function extractPlanInfo($plan): string
    {
        $nodeType = $plan['Node Type'] ?? 'Unknown';
        $totalCost = $plan['Total Cost'] ?? 0;
        $rows = $plan['Actual Rows'] ?? $plan['Plan Rows'] ?? 0;
        
        return "{$nodeType} (Cost: {$totalCost}, Rows: {$rows})";
    }
    
    // Test Methods
    
    private function testDashboardSummary($serviceId)
    {
        $startDate = now()->subDays(7);
        $endDate = now();
        
        return CapturedInformation::where('service_id', $serviceId)
            ->whereBetween('date_captured', [$startDate, $endDate])
            ->select('id', 'title', 'source', 'sentiment', 'date_captured', 'monitorable_type', 'monitorable_id')
            ->orderBy('date_captured', 'desc')
            ->limit(100)
            ->get();
    }
    
    private function testSentimentDistribution($serviceId)
    {
        return DB::table('captured_information')
            ->select('sentiment', DB::raw('COUNT(*) as count'))
            ->where('service_id', $serviceId)
            ->where('date_captured', '>=', now()->subDays(30))
            ->whereNotNull('sentiment')
            ->groupBy('sentiment')
            ->get();
    }
    
    private function testSourceAnalysis($serviceId)
    {
        return DB::table('captured_information')
            ->select('source', DB::raw('COUNT(*) as count'))
            ->where('service_id', $serviceId)
            ->where('date_captured', '>=', now()->subDays(7))
            ->groupBy('source')
            ->orderBy('count', 'desc')
            ->limit(10)
            ->get();
    }
    
    private function testRecentCaptures($serviceId)
    {
        return CapturedInformation::where('service_id', $serviceId)
            ->select('id', 'title', 'summary', 'source', 'date_captured', 'sentiment')
            ->orderBy('date_captured', 'desc')
            ->limit(50)
            ->get();
    }
    
    private function testWordBubble($serviceId)
    {
        return DB::select("
            SELECT
                lower(trim(entities_table.entity_value)) AS word,
                COUNT(*) as count
            FROM captured_information
            CROSS JOIN LATERAL jsonb_array_elements_text(
                CASE
                    WHEN key_entities IS NOT NULL AND jsonb_typeof(key_entities::jsonb) = 'array'
                    THEN key_entities::jsonb
                    ELSE '[]'::jsonb
                END
            ) AS entities_table(entity_value)
            WHERE captured_information.date_captured BETWEEN ? AND ?
              AND captured_information.service_id = ?
              AND captured_information.key_entities IS NOT NULL
              AND jsonb_array_length(captured_information.key_entities::jsonb) > 0
              AND trim(entities_table.entity_value) <> ''
            GROUP BY lower(trim(entities_table.entity_value))
            ORDER BY count DESC
            LIMIT 50
        ", [now()->subDays(7), now(), $serviceId]);
    }
    
    private function testPolymorphicLookup($serviceId)
    {
        return CapturedInformation::where('service_id', $serviceId)
            ->where('monitorable_type', 'App\\Models\\Keyword')
            ->whereBetween('date_captured', [now()->subDays(30), now()])
            ->select('monitorable_id', DB::raw('COUNT(*) as count'))
            ->groupBy('monitorable_id')
            ->orderBy('count', 'desc')
            ->limit(20)
            ->get();
    }
    
    private function testContentHashLookup($serviceId)
    {
        return DB::table('captured_information')
            ->select('content_hash', DB::raw('COUNT(*) as count'))
            ->where('service_id', $serviceId)
            ->whereNotNull('content_hash')
            ->groupBy('content_hash')
            ->havingRaw('COUNT(*) > 1')
            ->orderByRaw('COUNT(*) desc')
            ->limit(10)
            ->get();
    }
    
    private function testGeographicAnalysis($serviceId)
    {
        return DB::select("
            SELECT
                geo_data.geo_value AS location,
                COUNT(*) as count
            FROM captured_information
            CROSS JOIN LATERAL jsonb_array_elements_text(
                CASE
                    WHEN geographic_focus IS NOT NULL AND jsonb_typeof(geographic_focus::jsonb) = 'array'
                    THEN geographic_focus::jsonb
                    ELSE '[]'::jsonb
                END
            ) AS geo_data(geo_value)
            WHERE captured_information.service_id = ?
              AND captured_information.date_captured >= ?
              AND captured_information.geographic_focus IS NOT NULL
            GROUP BY geo_data.geo_value
            ORDER BY count DESC
            LIMIT 20
        ", [$serviceId, now()->subDays(30)]);
    }
    
    private function testFullTextSearch($serviceId)
    {
        return CapturedInformation::where('service_id', $serviceId)
            ->whereRaw("search_vector @@ plainto_tsquery('english', ?)", ['technology'])
            ->select('id', 'title', 'summary', 'source', 'date_captured')
            ->orderBy('date_captured', 'desc')
            ->limit(25)
            ->get();
    }
    
    private function testSentimentScore($serviceId)
    {
        return DB::table('captured_information')
            ->select('sentiment', DB::raw('AVG(sentiment_score) as avg_score'), DB::raw('COUNT(*) as count'))
            ->where('service_id', $serviceId)
            ->where('date_captured', '>=', now()->subDays(30))
            ->whereNotNull('sentiment_score')
            ->groupBy('sentiment')
            ->get();
    }
    
    private function saveResults($results, $beforeOptimization)
    {
        $filename = 'index_performance_' . ($beforeOptimization ? 'before' : 'after') . '_' . now()->format('Y-m-d_H-i-s') . '.json';
        $filepath = storage_path('app/' . $filename);
        
        file_put_contents($filepath, json_encode($results, JSON_PRETTY_PRINT));
        
        $this->info("Results saved to: {$filepath}");
    }
    
    private function displaySummary($results, $testSuffix)
    {
        $this->info('📊 Performance Summary' . $testSuffix);
        $this->info('=======================');
        
        $totalTime = 0;
        $totalRows = 0;
        $successfulTests = 0;
        
        foreach ($results as $testName => $result) {
            if (!isset($result['error'])) {
                $totalTime += $result['execution_time'];
                $totalRows += $result['rows_returned'];
                $successfulTests++;
            }
        }
        
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Execution Time', $totalTime . 'ms'],
                ['Average Query Time', round($totalTime / max($successfulTests, 1), 2) . 'ms'],
                ['Total Rows Processed', number_format($totalRows)],
                ['Successful Tests', $successfulTests . '/' . count($results)],
            ]
        );
        
        // Performance categories
        $fast = collect($results)->filter(fn($r) => !isset($r['error']) && $r['execution_time'] < 50)->count();
        $medium = collect($results)->filter(fn($r) => !isset($r['error']) && $r['execution_time'] >= 50 && $r['execution_time'] < 200)->count();
        $slow = collect($results)->filter(fn($r) => !isset($r['error']) && $r['execution_time'] >= 200)->count();
        
        $this->newLine();
        $this->info("Performance Distribution:");
        $this->line("  🟢 Fast (< 50ms): {$fast} queries");
        $this->line("  🟡 Medium (50-200ms): {$medium} queries");
        $this->line("  🔴 Slow (> 200ms): {$slow} queries");
        
        if ($slow > 0) {
            $this->newLine();
            $this->warn("Consider additional optimization for slow queries");
        }
    }
}
