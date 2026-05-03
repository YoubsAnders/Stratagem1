#!/usr/bin/env php
<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

echo "🚀 Ultra-High-Performance 5M Record Creator\n";
echo "==========================================\n";

$targetRecords = 5000000;
$currentCount = DB::table('captured_information')->count();

echo "Current records: {$currentCount}\n";
echo "Target records: {$targetRecords}\n";

if ($currentCount >= $targetRecords) {
    echo "✅ Already have enough records!\n";
    exit(0);
}

$needed = $targetRecords - $currentCount;
echo "Records needed: {$needed}\n\n";

// Get entity data once
echo "📊 Gathering entity data...\n";
$services = DB::table('services')->pluck('id')->toArray();
$keywords = DB::table('keywords')->pluck('id')->toArray();
$competitors = DB::table('competitors')->pluck('id')->toArray();

if (empty($services)) {
    echo "❌ No services found!\n";
    exit(1);
}

echo "Services: " . count($services) . ", Keywords: " . count($keywords) . ", Competitors: " . count($competitors) . "\n\n";

// Use very efficient batch strategy
$batchSize = 5000; // Larger batches for efficiency
$totalBatches = ceil($needed / $batchSize);

echo "Strategy: {$totalBatches} batches of {$batchSize} records each\n";
echo "Memory limit: " . ini_get('memory_limit') . "\n\n";

// Set memory limit higher
ini_set('memory_limit', '1G');

// Pre-define arrays for efficiency
$sources = ['TechCrunch', 'Reuters', 'BBC', 'CNN', 'Bloomberg', 'Forbes', 'Wired', 'Ars Technica', 'Engadget', 'The Verge'];
$sentiments = ['positive', 'negative', 'neutral'];
$contentTypes = ['news_article', 'blog_post', 'social_media', 'press_release', 'forum_post'];
$entities = [
    ['AI', 'Technology'], ['Market', 'Analysis'], ['Innovation', 'Business'], 
    ['Security', 'Cyber'], ['Cloud', 'Computing'], ['Mobile', 'Apps'],
    ['Data', 'Analytics'], ['Blockchain', 'Crypto'], ['Startup', 'Investment']
];
$geographics = [
    ['United States'], ['Europe'], ['Asia'], ['Global'], ['China'], ['India']
];

$totalCreated = 0;
$startTime = microtime(true);

for ($batch = 1; $batch <= $totalBatches; $batch++) {
    $recordsInBatch = min($batchSize, $needed - ($batch - 1) * $batchSize);
    
    echo sprintf("📦 Batch %d/%d (%d records)... ", $batch, $totalBatches, $recordsInBatch);
    
    // Generate batch data efficiently
    $values = [];
    $batchStartTime = microtime(true);
    
    for ($i = 0; $i < $recordsInBatch; $i++) {
        $service = $services[array_rand($services)];
        $useKeyword = !empty($keywords) && (rand(0, 1) || empty($competitors));
        
        if ($useKeyword) {
            $monitorableType = 'App\\\\Models\\\\Keyword';
            $monitorableId = "'" . $keywords[array_rand($keywords)] . "'";
        } else {
            $monitorableType = 'App\\\\Models\\\\Competitor';
            $monitorableId = "'" . $competitors[array_rand($competitors)] . "'";
        }
        
        $sentiment = $sentiments[array_rand($sentiments)];
        $daysBack = rand(0, 90);
        $capturedDate = Carbon::now()->subDays($daysBack)->subHours(rand(0, 23));
        $uuid = \Illuminate\Support\Str::uuid();
        $title = "Perf Test Article B{$batch}R{$i}";
        $entity = $entities[array_rand($entities)];
        $geo = $geographics[array_rand($geographics)];
        
        $sentimentScore = match($sentiment) {
            'positive' => round(rand(1, 100) / 100, 4),
            'negative' => round(rand(-100, -1) / 100, 4),
            'neutral' => round(rand(-10, 10) / 100, 4),
        };
        
        // Build SQL values efficiently
        $values[] = sprintf(
            "('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', %s, '%s', %f, '%s', '%s', '%s', 'en', '%s', '%s', '%s', %s, '%s', '%s', '%s')",
            $uuid,
            addslashes($title),
            addslashes("Summary for {$title}"),
            $sources[array_rand($sources)],
            "https://example.com/b{$batch}r{$i}",
            $capturedDate->copy()->subHours(rand(1, 24))->toDateTimeString(),
            $capturedDate->toDateTimeString(),
            $monitorableType,
            $monitorableId,
            $sentiment,
            $sentimentScore,
            json_encode($entity),
            json_encode(['tech', 'business']),
            json_encode($geo),
            $contentTypes[array_rand($contentTypes)],
            hash('sha256', $title . $service . $capturedDate->timestamp . $i . rand(1000, 9999)),
            addslashes("Excerpt for {$title}"),
            rand(0, 10) > 2 ? 'true' : 'false',
            $service,
            $capturedDate->toDateTimeString(),
            $capturedDate->toDateTimeString()
        );
    }
    
    // Execute single INSERT with all values
    $sql = "INSERT INTO captured_information (
        id, title, summary, source, link_to_source, date_published, date_captured,
        monitorable_type, monitorable_id, sentiment, sentiment_score, key_entities,
        topic_tags, geographic_focus, language, content_type, content_hash,
        original_content_excerpt, is_processed, service_id, created_at, updated_at
    ) VALUES " . implode(', ', $values);
    
    DB::statement($sql);
    
    $batchTime = round(microtime(true) - $batchStartTime, 2);
    $totalCreated += $recordsInBatch;
    
    echo "✅ {$batchTime}s ({$totalCreated}/{$needed})\n";
    
    // Memory management
    unset($values, $sql);
    
    if ($batch % 50 === 0) {
        gc_collect_cycles();
        $memoryUsage = round(memory_get_usage(true) / 1024 / 1024, 2);
        echo "   💾 Memory: {$memoryUsage}MB\n";
        
        // Update statistics periodically
        echo "   📊 Updating statistics...\n";
        DB::statement("ANALYZE captured_information");
    }
    
    // Small delay to prevent overwhelming the database
    if ($batch % 100 === 0) {
        sleep(1);
        $elapsed = round(microtime(true) - $startTime, 2);
        $rate = round($totalCreated / $elapsed, 0);
        $eta = round(($needed - $totalCreated) / $rate / 60, 1);
        echo "   ⏱️  Rate: {$rate} records/sec, ETA: {$eta} minutes\n";
    }
}

echo "\n🎯 Final updates...\n";

// Update search vectors in chunks to avoid memory issues
echo "📝 Updating search vectors (chunked)...\n";
$vectorBatchSize = 10000;
$totalRecords = DB::table('captured_information')->count();
$vectorBatches = ceil($totalRecords / $vectorBatchSize);

for ($i = 0; $i < $vectorBatches; $i++) {
    $offset = $i * $vectorBatchSize;
    echo "   Vector batch " . ($i + 1) . "/{$vectorBatches}...\n";
    
    DB::statement("
        UPDATE captured_information
        SET search_vector = to_tsvector('english',
            coalesce(title, '') || ' ' || coalesce(summary, '') || ' ' || coalesce(original_content_excerpt, '')
        )
        WHERE search_vector IS NULL
        AND id IN (
            SELECT id FROM captured_information 
            WHERE search_vector IS NULL 
            LIMIT {$vectorBatchSize}
        )
    ");
}

echo "📊 Final statistics update...\n";
DB::statement("ANALYZE captured_information");

$finalCount = DB::table('captured_information')->count();
$totalTime = round(microtime(true) - $startTime, 2);
$avgRate = round($totalCreated / $totalTime, 0);

echo "\n🎉 MASSIVE DATA CREATION COMPLETED!\n";
echo "==================================\n";
echo "Final record count: {$finalCount}\n";
echo "Records created: {$totalCreated}\n";
echo "Total time: {$totalTime} seconds\n";
echo "Average rate: {$avgRate} records/second\n";
echo "Database size increase: ~" . round($totalCreated * 2 / 1024, 2) . " MB\n";
