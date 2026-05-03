<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Source;
use App\Models\Service;
use App\Models\Category;
use Illuminate\Support\Str;
use Carbon\Carbon;

class PortDoualaGoogleNewsSeeder extends Seeder
{
    /**
     * Google News RSS Sources for Port Douala Categories
     * The RSS crawler will use these sources with language and category filters
     */
    public function run(): void
    {
        // Ensure Services and Categories are seeded first
        $services = Service::all();
        $categories = Category::all();

        if ($services->isEmpty()) {
            $this->command->warn('Services must be seeded first! Skipping PortDoualaGoogleNewsSeeder.');
            return;
        }

        if ($categories->isEmpty()) {
            $this->command->warn('Categories must be seeded first! Skipping PortDoualaGoogleNewsSeeder.');
            return;
        }

        // Get the first service for assignment
        $service = $services->first();

        // Category names from PortDoualaStrategicCategorySeeder
        $categoryNames = [
            'Concurrents & écosystème régional',
            'Institutions & Port Autonome',
            'Conventions, accords & partenariats',
            'Activités portuaires',
            'Statistiques & rapports',
            'Concurrence & benchmarking',
            'Pays enclavés utilisateurs du Port',
            'Finances & développement',
            'Sécurité & réglementation',
            'Ports concurrents & régionaux',
            'Femmes & secteur maritime',
            'Contexte social & politique autour du Port',
            'Relations internationales & diplomatie',
            'Économie & compétitivité',
            'Infrastructures & projets',
            'Environnement & sécurité',
            'Innovation & digitalisation'
        ];

        $this->command->info('Starting to seed Google News RSS sources for Port Douala categories...');

        foreach ($categoryNames as $categoryName) {
            // Find the corresponding category in the database
            $category = $categories->where('name', $categoryName)->first();
            
            if (!$category) {
                $this->command->warn("Category '{$categoryName}' not found! Skipping this source.");
                continue;
            }

            $sourceName = "Google News RSS - {$categoryName}";
            $searchQuery = $this->generateSearchQuery($categoryName);

            $source = Source::firstOrCreate(
                ['name' => $sourceName],
                [
                    'id' => (string) Str::uuid(),
                    'name' => $sourceName,
                    'type' => 'rss_feed',
                    'base_url' => 'https://news.google.com/rss/',
                    'endpoint_path' => $searchQuery,
                    'api_key' => null, // Not needed for RSS
                    'auth_header' => null, // Not needed for RSS
                    'max_results_per_source' => 50,
                    'enable_javascript_rendering' => false,
                    'target_elements_css_selectors' => null, // Not needed for RSS
                    'user_agent_pool' => null,
                    'proxy_config' => null,
                    'crawl_depth_links' => 0, // Not needed for RSS
                    'include_url_patterns' => null,
                    'exclude_url_patterns' => null,
                    'rate_limit_ms' => 3000, // 3 seconds between requests
                    'timeout_seconds' => 30,
                    'is_active' => true,
                    'is_reachable' => false, // Will be checked later
                    'service_id' => $service->id,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ]
            );

            // Attach source to its corresponding category
            if (!$source->categories()->where('category_id', $category->id)->exists()) {
                $source->categories()->attach($category->id);
            }

            $this->command->info("Created/Updated Google News RSS source: {$source->name}");
            $this->command->info("  Search Query: {$searchQuery}");
            $this->command->info("  Assigned to category: {$category->name}");
        }

        $this->command->info('Google News RSS sources seeding completed successfully!');
        $this->command->info('Note: RSS crawler will use these sources with language and category filters from keywords/competitors.');
    }

    /**
     * Generate Google News RSS search query based on category
     */
    private function generateSearchQuery(string $categoryName): string
    {
        // Category-specific terms without base query restriction
        $categoryTerms = [
            'Concurrents & écosystème régional' => 'concurrents+écosystème+régional',
            'Institutions & Port Autonome' => 'institutions+port+autonome',
            'Conventions, accords & partenariats' => 'conventions+accords+partenariats',
            'Activités portuaires' => 'activités+portuaires',
            'Statistiques & rapports' => 'statistiques+rapports',
            'Concurrence & benchmarking' => 'concurrence+benchmarking',
            'Pays enclavés utilisateurs du Port' => 'pays+enclavés+utilisateurs',
            'Finances & développement' => 'finances+développement',
            'Sécurité & réglementation' => 'sécurité+réglementation',
            'Ports concurrents & régionaux' => 'ports+concurrents+régionaux',
            'Femmes & secteur maritime' => 'femmes+secteur+maritime',
            'Contexte social & politique autour du Port' => 'contexte+social+politique',
            'Relations internationales & diplomatie' => 'relations+internationales+diplomatie',
            'Économie & compétitivité' => 'économie+compétitivité',
            'Infrastructures & projets' => 'infrastructures+projets',
            'Environnement & sécurité' => 'environnement+sécurité',
            'Innovation & digitalisation' => 'innovation+digitalisation'
        ];

        $categoryTerm = $categoryTerms[$categoryName] ?? str_replace(' ', '+', strtolower($categoryName));
        
        return "search?q={$categoryTerm}";
    }
}
