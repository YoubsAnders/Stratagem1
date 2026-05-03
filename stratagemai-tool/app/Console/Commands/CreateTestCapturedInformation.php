<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\CapturedInformation;
use App\Models\Service;
use App\Models\Keyword;
use App\Models\Competitor;

class CreateTestCapturedInformation extends Command
{
    protected $signature = 'db:create-test-captured-info {--count=1000 : Number of records to create}';
    protected $description = 'Create test captured information data for performance testing';

    public function handle()
    {
        $count = (int) $this->option('count');
        
        $this->info("🧪 Creating {$count} test captured information records");
        $this->info('====================================================');
        
        // Check existing data
        $existingCount = CapturedInformation::count();
        if ($existingCount > 0) {
            $this->warn("Found {$existingCount} existing captured information records");
            
            if (!$this->confirm('Do you want to add more test data?', true)) {
                $this->info('Operation cancelled');
                return 0;
            }
        }
        
        // Check dependencies
        $services = Service::all();
        $keywords = Keyword::all();
        $competitors = Competitor::all();
        
        if ($services->isEmpty()) {
            $this->error('No services found. Please create services first.');
            return 1;
        }
        
        $this->info("Available entities:");
        $this->line("  Services: {$services->count()}");
        $this->line("  Keywords: {$keywords->count()}");
        $this->line("  Competitors: {$competitors->count()}");
        $this->newLine();
        
        // Create test data
        $this->createTestData($count, $services, $keywords, $competitors);
        
        // Update statistics
        $this->info('📊 Updating database statistics...');
        DB::statement('ANALYZE captured_information');
        
        $finalCount = CapturedInformation::count();
        $this->info("✅ Test data creation completed!");
        $this->info("📈 Total captured information records: {$finalCount}");
        
        return 0;
    }
    
    private function createTestData($count, $services, $keywords, $competitors)
    {
        $sources = [
            'TechCrunch', 'Reuters', 'BBC News', 'CNN', 'Bloomberg',
            'The Verge', 'Ars Technica', 'Wired', 'Engadget', 'ZDNet',
            'Forbes', 'The Guardian', 'New York Times', 'Wall Street Journal',
            'Fast Company', 'Mashable', 'VentureBeat', 'TechRadar'
        ];
        
        $sentiments = ['positive', 'negative', 'neutral'];
        
        $contentTypes = [
            'news_article', 'blog_post', 'social_media', 
            'press_release', 'forum_post', 'website_page'
        ];
        
        $sampleTitles = [
            'AI Revolution Transforms Industry Landscape',
            'Market Analysis Shows Unprecedented Growth',
            'Technology Trends Shaping the Future',
            'Innovation Drives Digital Transformation',
            'Cybersecurity Challenges in Modern Era',
            'Cloud Computing Adoption Accelerates',
            'Sustainable Technology Solutions Emerge',
            'Mobile Device Market Reaches New Heights',
            'Data Privacy Regulations Reshape Business',
            'Blockchain Technology Gains Mainstream Adoption',
            'Machine Learning Breakthrough Announced',
            'Startup Ecosystem Thrives Despite Challenges',
            'Investment Flows Into Tech Sector',
            'Global Technology Summit Highlights Progress',
            'Industry Leaders Share Vision for Future',
            'Emerging Markets Drive Technology Growth',
            'Scientific Research Yields New Discoveries',
            'Corporate Strategy Adapts to Digital Age',
            'Consumer Behavior Shifts in Digital Era',
            'Regulatory Framework Evolves for Technology'
        ];
        
        $sampleEntities = [
            ['AI', 'Machine Learning', 'Technology', 'Innovation'],
            ['Market', 'Growth', 'Analysis', 'Economy'],
            ['Digital', 'Transformation', 'Business', 'Strategy'],
            ['Security', 'Cyber', 'Protection', 'Privacy'],
            ['Cloud', 'Computing', 'Infrastructure', 'SaaS'],
            ['Mobile', 'Device', 'Technology', 'Apps'],
            ['Data', 'Privacy', 'Regulation', 'GDPR'],
            ['Blockchain', 'Cryptocurrency', 'Finance', 'DeFi'],
            ['Startup', 'Investment', 'Venture Capital', 'Funding'],
            ['Research', 'Science', 'Development', 'Innovation']
        ];
        
        $geographicFoci = [
            ['United States', 'North America'],
            ['Europe', 'European Union'],
            ['Asia', 'Asia Pacific'],
            ['Global', 'Worldwide'],
            ['United Kingdom', 'Europe'],
            ['China', 'Asia'],
            ['Silicon Valley', 'California'],
            ['India', 'South Asia'],
            ['Germany', 'Europe'],
            ['Japan', 'Asia']
        ];
        
        $progressBar = $this->output->createProgressBar($count);
        $progressBar->start();
        
        $testData = [];
        // Smaller batch size for large datasets to avoid memory issues
        $batchSize = $count > 50000 ? 500 : 1000;
        $created = 0;
        
        for ($i = 0; $i < $count; $i++) {
            // Memory management for large datasets
            if ($i > 0 && $i % 10000 === 0) {
                gc_collect_cycles(); // Force garbage collection
                if (memory_get_usage(true) > 256 * 1024 * 1024) { // If using more than 256MB
                    $this->warn("High memory usage detected. Reducing batch size.");
                    $batchSize = min($batchSize, 100);
                }
            }
            $service = $services->random();
            
            // Randomly choose between keyword and competitor
            $useKeyword = !$keywords->isEmpty() && (rand(0, 1) || $competitors->isEmpty());
            
            if ($useKeyword) {
                $monitorableType = 'App\\Models\\Keyword';
                $monitorableId = $keywords->random()->id;
            } else {
                $monitorableType = 'App\\Models\\Competitor';
                $monitorableId = $competitors->random()->id;
            }
            
            $sentiment = $sentiments[array_rand($sentiments)];
            $title = $sampleTitles[array_rand($sampleTitles)];
            $entities = $sampleEntities[array_rand($sampleEntities)];
            $geography = $geographicFoci[array_rand($geographicFoci)];
            
            // Create more realistic date distribution
            $daysBack = $this->getWeightedDaysBack();
            $capturedDate = now()->subDays($daysBack)->subHours(rand(0, 23))->subMinutes(rand(0, 59));
            $publishedDate = $capturedDate->copy()->subHours(rand(0, 48));
            
            $testData[] = [
                'id' => \Illuminate\Support\Str::uuid(),
                'title' => $title . ' - Report #' . ($i + 1),
                'summary' => $this->generateSummary($title, $entities),
                'source' => $sources[array_rand($sources)],
                'link_to_source' => 'https://example.com/article-' . ($i + 1) . '?source=test',
                'date_published' => $publishedDate,
                'date_captured' => $capturedDate,
                'monitorable_type' => $monitorableType,
                'monitorable_id' => $monitorableId,
                'sentiment' => $sentiment,
                'sentiment_score' => $this->generateSentimentScore($sentiment),
                'key_entities' => json_encode($entities),
                'topic_tags' => json_encode(['technology', 'business', 'innovation', 'market']),
                'geographic_focus' => json_encode($geography),
                'language' => 'en',
                'content_type' => $contentTypes[array_rand($contentTypes)],
                'content_hash' => hash('sha256', $title . $service->id . $capturedDate->timestamp . $i . $monitorableId . rand(1000, 9999)),
                'original_content_excerpt' => $this->generateExcerpt($title, $entities),
                'crawl_metadata' => json_encode([
                    'crawler' => 'test-generator',
                    'version' => '1.0',
                    'processing_time' => rand(100, 5000),
                    'source_reliability' => rand(70, 100)
                ]),
                'is_processed' => rand(0, 10) > 2, // 80% processed
                'service_id' => $service->id,
                'created_at' => $capturedDate,
                'updated_at' => $capturedDate->copy()->addMinutes(rand(1, 60)),
            ];
            
            $created++;
            
            // Insert in batches
            if (count($testData) >= $batchSize) {
                DB::table('captured_information')->insert($testData);
                $testData = []; // Clear the array to free memory
                $progressBar->advance($batchSize);
                
                // Force garbage collection for large datasets
                if ($count > 50000) {
                    gc_collect_cycles();
                }
            }
        }
        
        // Insert remaining records
        if (!empty($testData)) {
            DB::table('captured_information')->insert($testData);
            $progressBar->advance(count($testData));
        }
        
        $progressBar->finish();
        $this->newLine();
        
        // Update search vectors
        $this->info('📝 Updating search vectors...');
        DB::statement("
            UPDATE captured_information
            SET search_vector = to_tsvector('english',
                coalesce(title, '') || ' ' || coalesce(summary, '') || ' ' || coalesce(original_content_excerpt, '')
            )
            WHERE search_vector IS NULL
        ");
        
        $this->info("✅ Created {$created} test records successfully");
    }
    
    private function getWeightedDaysBack(): int
    {
        // Weight recent dates more heavily
        $weights = [
            0 => 20,  // Today - 20%
            1 => 15,  // Yesterday - 15%
            2 => 10,  // 2 days ago - 10%
            3 => 8,   // 3 days ago - 8%
            7 => 15,  // 1 week - 15%
            14 => 12, // 2 weeks - 12%
            30 => 10, // 1 month - 10%
            60 => 5,  // 2 months - 5%
            90 => 5   // 3 months - 5%
        ];
        
        $rand = rand(1, 100);
        $cumulative = 0;
        
        foreach ($weights as $days => $weight) {
            $cumulative += $weight;
            if ($rand <= $cumulative) {
                return $days + rand(0, $days > 7 ? 7 : $days); // Add some randomness
            }
        }
        
        return 30; // Fallback
    }
    
    private function generateSentimentScore(string $sentiment): float
    {
        return match($sentiment) {
            'positive' => round(rand(10, 100) / 100, 4),
            'negative' => round(rand(-100, -10) / 100, 4),
            'neutral' => round(rand(-15, 15) / 100, 4),
        };
    }
    
    private function generateSummary(string $title, array $entities): string
    {
        $templates = [
            "This comprehensive analysis of {title} reveals significant insights into {entity1} and {entity2}. The findings suggest important implications for the industry.",
            "A detailed examination of {title} highlights the growing importance of {entity1} in modern {entity2} strategies and market dynamics.",
            "Recent developments in {title} demonstrate how {entity1} and {entity2} are reshaping traditional business approaches and consumer expectations.",
            "This report on {title} provides valuable perspectives on {entity1} trends and their impact on {entity2} across various market segments.",
            "Industry experts analyze {title} and its relationship to emerging {entity1} technologies and evolving {entity2} methodologies."
        ];
        
        $template = $templates[array_rand($templates)];
        
        return str_replace([
            '{title}', 
            '{entity1}', 
            '{entity2}'
        ], [
            strtolower($title),
            $entities[0] ?? 'technology',
            $entities[1] ?? 'business'
        ], $template);
    }
    
    private function generateExcerpt(string $title, array $entities): string
    {
        $excerpts = [
            "The latest research indicates that {entity1} adoption has increased significantly, with {entity2} leading the transformation across multiple sectors.",
            "Industry analysis shows {entity1} integration with {entity2} systems has created new opportunities for innovation and competitive advantage.",
            "Market data reveals {entity1} technologies are driving substantial changes in {entity2} operations and strategic planning initiatives.",
            "Expert commentary suggests {entity1} developments will continue to influence {entity2} market dynamics throughout the coming quarters.",
            "Comprehensive studies demonstrate how {entity1} implementation affects {entity2} performance metrics and organizational efficiency."
        ];
        
        $excerpt = $excerpts[array_rand($excerpts)];
        
        return str_replace([
            '{entity1}', 
            '{entity2}'
        ], [
            $entities[0] ?? 'technology',
            $entities[1] ?? 'business'
        ], $excerpt);
    }
}
