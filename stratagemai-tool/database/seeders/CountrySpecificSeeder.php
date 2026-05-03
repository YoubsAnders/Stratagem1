<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CountryConfiguration;
use App\Models\Keyword;
use App\Models\Category;
use App\Models\Competitor;
use App\Models\Source;
use App\Models\User;
use Carbon\Carbon;

class CountrySpecificSeeder extends Seeder
{
    /**
     * Seed data specific to a country
     */
    public function run(string $countryCode = null): void
    {
        if (!$countryCode) {
            $activeCountry = CountryConfiguration::getActiveCountry();
            $countryCode = $activeCountry ? $activeCountry->country_code : 'CM';
        }

        $this->command->info("Seeding data for country: {$countryCode}");

        switch ($countryCode) {
            case 'CM': // Cameroun
                $this->seedCameroonData();
                break;
            case 'CF': // République Centrafricaine
                $this->seedCentralAfricanRepublicData();
                break;
            case 'TD': // Tchad
                $this->seedChadData();
                break;
            default:
                $this->command->error("Unknown country code: {$countryCode}");
                return;
        }

        $this->command->info("Country-specific seeding completed for {$countryCode}");
    }

    private function seedCameroonData(): void
    {
        $this->command->info("Seeding Cameroon-specific data...");

        // Les données Cameroun sont déjà dans les seeders existants
        // On peut ajouter des spécificités supplémentaires ici si nécessaire

        $this->command->info("Cameroon data seeding completed.");
    }

    private function seedCentralAfricanRepublicData(): void
    {
        $this->command->info("Seeding Central African Republic-specific data...");

        $users = User::all();
        $categories = Category::all();

        if ($users->isEmpty() || $categories->isEmpty()) {
            $this->command->warn('Users and Categories must be seeded first!');
            return;
        }

        // Mots-clés spécifiques RCA
        $rcaKeywords = [
            ['phrase' => 'Économie Centrafrique', 'category' => 'economie-competitivite', 'priority' => 'high'],
            ['phrase' => 'Commerce extérieur RCA', 'category' => 'economie-competitivite', 'priority' => 'high'],
            ['phrase' => 'Investissements Bangui', 'category' => 'finances-developpement', 'priority' => 'high'],
            ['phrase' => 'Port Bangui développement', 'category' => 'infrastructures-projets', 'priority' => 'high'],
            ['phrase' => 'Corridor Bangui Douala', 'category' => 'statistiques-rapports', 'priority' => 'critical'],
            ['phrase' => 'Logistique Centrafrique', 'category' => 'economie-competitivite', 'priority' => 'high'],
        ];

        $this->createKeywordsForCountry($rcaKeywords, 'CF', $categories, $users);

        $this->command->info("Central African Republic data seeding completed.");
    }

    private function seedChadData(): void
    {
        $this->command->info("Seeding Chad-specific data...");

        $users = User::all();
        $categories = Category::all();

        if ($users->isEmpty() || $categories->isEmpty()) {
            $this->command->warn('Users and Categories must be seeded first!');
            return;
        }

        // Mots-clés spécifiques Tchad
        $chadKeywords = [
            ['phrase' => 'Économie Tchad', 'category' => 'economie-competitivite', 'priority' => 'high'],
            ['phrase' => 'Commerce N\'Djamena', 'category' => 'economie-competitivite', 'priority' => 'high'],
            ['phrase' => 'Investissements Tchad', 'category' => 'finances-developpement', 'priority' => 'high'],
            ['phrase' => 'Port N\'Djamena développement', 'category' => 'infrastructures-projets', 'priority' => 'high'],
            ['phrase' => 'Corridor N\'Djamena Douala', 'category' => 'statistiques-rapports', 'priority' => 'critical'],
            ['phrase' => 'Logistique Tchad', 'category' => 'economie-competitivite', 'priority' => 'high'],
        ];

        $this->createKeywordsForCountry($chadKeywords, 'TD', $categories, $users);

        $this->command->info("Chad data seeding completed.");
    }

    private function createKeywordsForCountry(array $keywords, string $countryCode, $categories, $users): void
    {
        $geographicFocusIds = $this->getGeographicFocusIds([$countryCode]);

        foreach ($keywords as $keywordData) {
            $categorySlug = $keywordData['category'];
            $category = $categories->where('slug', $categorySlug)->first();

            if (!$category) {
                $this->command->warn("Category with slug '{$categorySlug}' not found for keyword '{$keywordData['phrase']}'");
                continue;
            }

            $fetchFrequency = match($keywordData['priority']) {
                'critical' => 'hourly',
                'high' => 'daily',
                'normal' => 'weekly',
                'low' => 'weekly',
                default => 'daily'
            };

            Keyword::firstOrCreate([
                'phrase' => $keywordData['phrase'],
            ], [
                'category_id' => $category->id,
                'fetch_frequency' => $fetchFrequency,
                'custom_frequency_hours' => null,
                'data_retention_months' => 12,
                'geographic_focus' => json_encode($geographicFocusIds),
                'languages' => json_encode(['french', 'english']),
                'source_preferences' => json_encode(['official_sources', 'news_outlets']),
                'source_exclusions' => json_encode([]),
                'send_alerts' => true,
                'alert_conditions' => json_encode(['mentions_increase', 'new_developments']),
                'alert_channels' => json_encode(['email', 'dashboard']),
                'is_active' => true,
                'last_crawled_at' => null,
                'next_crawl_at' => Carbon::now()->addHour(),
                'priority' => $keywordData['priority'],
                'service_id' => null,
                'created_by' => $users->random()->id,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        }
    }

    private function getGeographicFocusIds(array $countryCodes): array
    {
        return \App\Models\GeographicFocus::whereIn('code', $countryCodes)->pluck('id')->toArray();
    }
}