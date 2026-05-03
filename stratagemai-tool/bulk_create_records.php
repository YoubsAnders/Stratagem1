#!/usr/bin/env php
<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

echo "🚀 High-Performance Bulk Data Creator\n";
echo "====================================\n";

$targetRecords = 500000; // Target 500K records
$currentCount = DB::table('captured_information')->count();

echo "Current records: {$currentCount}\n";
echo "Target records: {$targetRecords}\n";

if ($currentCount >= $targetRecords) {
    echo "✅ Already have enough records!\n";
    exit(0);
}

$needed = $targetRecords - $currentCount;
echo "Records needed: {$needed}\n\n";

// Get service IDs
$services = DB::table('services')->pluck('id')->toArray();
$keywords = DB::table('keywords')->pluck('id')->toArray();
$competitors = DB::table('competitors')->pluck('id')->toArray();

if (empty($services)) {
    echo "❌ No services found!\n";
    exit(1);
}

echo "Available services: " . count($services) . "\n";
echo "Available keywords: " . count($keywords) . "\n";
echo "Available competitors: " . count($competitors) . "\n\n";

$batchSize = 1000;
$batches = ceil($needed / $batchSize);

echo "Creating {$needed} records in {$batches} batches of {$batchSize}...\n\n";

$sources = ['TechCrunch', 'Reuters', 'BBC', 'CNN', 'Bloomberg', 'Forbes', 'Wired'];
$sentiments = ['positive', 'negative', 'neutral'];
$contentTypes = ['news_article', 'blog_post', 'social_media', 'press_release'];

for ($batch = 1; $batch <= $batches; $batch++) {
    $recordsInBatch = min($batchSize, $needed - ($batch - 1) * $batchSize);
    
    echo "📦 Batch {$batch}/{$batches} ({$recordsInBatch} records)... ";
    
    $data = [];
    for ($i = 0; $i < $recordsInBatch; $i++) {
        $service = $services[array_rand($services)];
        $useKeyword = !empty($keywords) && (rand(0, 1) || empty($competitors));
        
        if ($useKeyword) {
            $monitorableType = 'App\\Models\\Keyword';
            $monitorableId = $keywords[array_rand($keywords)];
        } else {
            $monitorableType = 'App\\Models\\Competitor';
            $monitorableId = $competitors[array_rand($competitors)];
        }
        
        $sentiment = $sentiments[array_rand($sentiments)];
        $daysBack = rand(0, 90);
        $capturedDate = Carbon::now()->subDays($daysBack)->subHours(rand(0, 23));
        $title = "Performance Test Article " . ($batch * $batchSize + $i);
        
        $data[] = [
            'id' => \Illuminate\Support\Str::uuid(),
            'title' => $title,
            'summary' => "Test summary for performance testing. Batch {$batch}, Record {$i}.",
            'source' => $sources[array_rand($sources)],
            'link_to_source' => "https://example.com/test-{$batch}-{$i}",
            'date_published' => $capturedDate->copy()->subHours(rand(1, 24)),
            'date_captured' => $capturedDate,
            'monitorable_type' => $monitorableType,
            'monitorable_id' => $monitorableId,
            'sentiment' => $sentiment,
            'sentiment_score' => match($sentiment) {
                'positive' => round(rand(1, 100) / 100, 4),
                'negative' => round(rand(-100, -1) / 100, 4),
                'neutral' => round(rand(-10, 10) / 100, 4),
            },
            'key_entities' => json_encode(['Technology', 'Business', 'Market']),
            'topic_tags' => json_encode(['tech', 'business']),
            'geographic_focus' => json_encode(['Global']),
            'language' => 'en',
            'content_type' => $contentTypes[array_rand($contentTypes)],
            'content_hash' => hash('sha256', $title . $service . $capturedDate->timestamp . $i . rand(1000, 9999)),
            'original_content_excerpt' => "Excerpt for {$title}",
            'crawl_metadata' => json_encode(['test' => true, 'batch' => $batch]),
            'is_processed' => rand(0, 10) > 2,
            'service_id' => $service,
            'created_at' => $capturedDate,
            'updated_at' => $capturedDate,
        ];
    }
    
    // Insert batch
    DB::table('captured_information')->insert($data);
    echo "✅ Done\n";
    
    // Memory cleanup
    unset($data);
    if ($batch % 10 === 0) {
        gc_collect_cycles();
    }
}

echo "\n🎯 Updating search vectors...\n";
DB::statement("
    UPDATE captured_information
    SET search_vector = to_tsvector('english',
        coalesce(title, '') || ' ' || coalesce(summary, '') || ' ' || coalesce(original_content_excerpt, '')
    )
    WHERE search_vector IS NULL
");

echo "📊 Updating database statistics...\n";
DB::statement("ANALYZE captured_information");

$finalCount = DB::table('captured_information')->count();
echo "\n🎉 Bulk creation completed!\n";
echo "Final record count: {$finalCount}\n";
echo "Records created: " . ($finalCount - $currentCount) . "\n";
