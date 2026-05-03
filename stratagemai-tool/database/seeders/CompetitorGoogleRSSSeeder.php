<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Source;
use App\Models\Service;
use App\Models\Category;
use Illuminate\Support\Str;
use Carbon\Carbon;

class CompetitorGoogleRSSSeeder extends Seeder
{
    /**
     * Run the database seeds for Google RSS feeds targeting competitors
     * Creates generic Google News RSS sources for competitor monitoring
     */
    public function run(): void
    {
        $services = Service::all();
        $categories = Category::all();

        if ($services->isEmpty()) {
            $this->command->warn('Services must be seeded first! Skipping CompetitorGoogleRSSSeeder.');
            return;
        }

        if ($categories->isEmpty()) {
            $this->command->warn('Categories must be seeded first! Skipping CompetitorGoogleRSSSeeder.');
            return;
        }

        $this->command->info('Starting Competitor Google RSS feed seeding...');

        // Find the competitor category (port-competition)
        $competitorCategory = $categories->where('slug', 'port-competition')->first();
        
        if (!$competitorCategory) {
            $this->command->warn('Competitor category "port-competition" not found! Skipping CompetitorGoogleRSSSeeder.');
            return;
        }

        // Create Google RSS sources for competitor monitoring
        $this->createCompetitorGoogleRSSSources($services->first(), $competitorCategory);

        $this->command->info('Competitor Google RSS Seeder completed!');
    }

    /**
     * Create Google RSS sources for competitor monitoring
     */
    private function createCompetitorGoogleRSSSources(Service $service, Category $competitorCategory): void
    {
        $this->command->info('Creating Google RSS source for competitor monitoring...');

        // Single generic Google RSS source for competitors
        $this->createCompetitorRSSSource($service, $competitorCategory);
    }

    /**
     * Create a single competitor RSS source
     */
    private function createCompetitorRSSSource(Service $service, Category $competitorCategory): void
    {
        // Create the source
        $source = Source::firstOrCreate(
            ['name' => 'Google News - Competitors RSS'],
            [
                'id' => (string) Str::uuid(),
                'name' => 'Google News - Competitors RSS',
                'type' => 'rss_feed',
                'base_url' => 'https://news.google.com/rss',
                'endpoint_path' => null,
                'api_key' => null,
                'auth_header' => null,
                'max_results_per_source' => 100,
                'enable_javascript_rendering' => false,
                'target_elements_css_selectors' => json_encode(['title', 'description', 'link', 'pubDate']),
                'user_agent_pool' => null,
                'proxy_config' => null,
                'crawl_depth_links' => 1,
                'include_url_patterns' => null,
                'exclude_url_patterns' => json_encode(['/wp-admin/', '/admin/', '/login/', '/register/']),
                'rate_limit_ms' => 5000,
                'timeout_seconds' => 30,
                'is_active' => true,
                'service_id' => $service->id,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]
        );

        // Attach to competitor category
        if (!$source->categories()->where('category_id', $competitorCategory->id)->exists()) {
            $source->categories()->attach($competitorCategory->id);
        }

        $this->command->info("Created/Updated competitor RSS source: Google News - Competitors RSS");
    }
}
