<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Keyword;
use App\Models\Category;
use App\Models\User;
use App\Models\AlertCondition;
use App\Models\GeographicFocus; // Import GeographicFocus model
use App\Models\Language;         // Import Language model
use App\Models\SourcePreference; // Import SourcePreference model
use App\Models\SourceExclusion;  // Import SourceExclusion model
use App\Models\Source;           // Import Source model for many-to-many
use Carbon\Carbon;

class KeywordSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();
        $categories = Category::all();
        $allSources = Source::all(); // Fetch all sources

        if ($users->isEmpty() || $categories->isEmpty()) {
            $this->command->warn('Users and Categories must be seeded first!');
            return;
        }

        if ($allSources->isEmpty()) {
            $this->command->warn('Sources must be seeded first! Skipping source attachment for Keywords.');
            // Continue seeding keywords without sources if no sources exist
        }

        // Fetch all active IDs from lookup tables
        // All lookup tables now pluck 'id' as per your getOptions() method logic
        $geographicFocusIds = GeographicFocus::where('is_active', true)->pluck('id')->toArray();
        $languageIds = Language::where('is_active', true)->pluck('id')->toArray();
        $sourcePreferenceIds = SourcePreference::where('is_active', true)->pluck('id')->toArray();
        $sourceExclusionIds = SourceExclusion::where('is_active', true)->pluck('id')->toArray();

        // Fetch general alert conditions (those not tied to any specific monitorable)
        $generalAlertConditions = AlertCondition::pluck('id')->toArray();

        $keywordsData = [
            // Technology
            ['phrase' => 'artificial intelligence', 'category' => 'artificial-intelligence'],
            ['phrase' => 'machine learning', 'category' => 'artificial-intelligence'],
            ['phrase' => 'deep learning', 'category' => 'artificial-intelligence'],
            ['phrase' => 'neural networks', 'category' => 'artificial-intelligence'],
            ['phrase' => 'natural language processing', 'category' => 'artificial-intelligence'],
            ['phrase' => 'computer vision', 'category' => 'artificial-intelligence'],
            ['phrase' => 'robotics automation', 'category' => 'artificial-intelligence'],

            // Cybersecurity
            ['phrase' => 'data breach', 'category' => 'cybersecurity'],
            ['phrase' => 'ransomware attack', 'category' => 'cybersecurity'],
            ['phrase' => 'phishing scam', 'category' => 'cybersecurity'],
            ['phrase' => 'zero-day vulnerability', 'category' => 'cybersecurity'],
            ['phrase' => 'endpoint security', 'category' => 'cybersecurity'],
            ['phrase' => 'cyber threat intelligence', 'category' => 'cybersecurity'],
            ['phrase' => 'penetration testing', 'category' => 'cybersecurity'],

            // Cloud Computing
            ['phrase' => 'cloud migration', 'category' => 'cloud-computing'],
            ['phrase' => 'AWS services', 'category' => 'cloud-computing'],
            ['phrase' => 'Azure deployment', 'category' => 'cloud-computing'],
            ['phrase' => 'Google Cloud Platform', 'category' => 'cloud-computing'],
            ['phrase' => 'serverless computing', 'category' => 'cloud-computing'],
            ['phrase' => 'cloud security', 'category' => 'cloud-computing'],
            ['phrase' => 'multi-cloud strategy', 'category' => 'cloud-computing'],

            // Healthcare
            ['phrase' => 'telemedicine', 'category' => 'healthcare'],
            ['phrase' => 'digital health', 'category' => 'healthcare'],
            ['phrase' => 'electronic health records', 'category' => 'healthcare'],
            ['phrase' => 'medical devices', 'category' => 'healthcare'],
            ['phrase' => 'pharmaceutical research', 'category' => 'healthcare'],
            ['phrase' => 'precision medicine', 'category' => 'healthcare'],
            ['phrase' => 'healthcare AI', 'category' => 'healthcare'],

            // Finance & Banking
            ['phrase' => 'fintech innovation', 'category' => 'finance-banking'],
            ['phrase' => 'digital banking', 'category' => 'finance-banking'],
            ['phrase' => 'cryptocurrency', 'category' => 'blockchain-cryptocurrency'],
            ['phrase' => 'blockchain technology', 'category' => 'blockchain-cryptocurrency'],
            ['phrase' => 'DeFi protocols', 'category' => 'blockchain-cryptocurrency'],
            ['phrase' => 'mobile payments', 'category' => 'finance-banking'],
            ['phrase' => 'robo-advisors', 'category' => 'finance-banking'],

            // E-commerce
            ['phrase' => 'e-commerce platform', 'category' => 'e-commerce'],
            ['phrase' => 'online marketplace', 'category' => 'e-commerce'],
            ['phrase' => 'digital storefront', 'category' => 'e-commerce'],
            ['phrase' => 'shopping cart abandonment', 'category' => 'e-commerce'],
            ['phrase' => 'conversion optimization', 'category' => 'e-commerce'],
            ['phrase' => 'omnichannel retail', 'category' => 'retail-consumer-goods'],
            ['phrase' => 'customer experience', 'category' => 'retail-consumer-goods'],

            // Social Media
            ['phrase' => 'social media marketing', 'category' => 'social-media'],
            ['phrase' => 'influencer marketing', 'category' => 'social-media'],
            ['phrase' => 'content strategy', 'category' => 'social-media'],
            ['phrase' => 'social commerce', 'category' => 'social-media'],
            ['phrase' => 'community management', 'category' => 'social-media'],
            ['phrase' => 'viral content', 'category' => 'social-media'],
            ['phrase' => 'engagement metrics', 'category' => 'social-media'],

            // Energy & Sustainability
            ['phrase' => 'renewable energy', 'category' => 'energy-sustainability'],
            ['phrase' => 'solar power', 'category' => 'energy-sustainability'],
            ['phrase' => 'wind energy', 'category' => 'energy-sustainability'],
            ['phrase' => 'electric vehicles', 'category' => 'automotive'],
            ['phrase' => 'battery technology', 'category' => 'automotive'],
            ['phrase' => 'carbon footprint', 'category' => 'energy-sustainability'],
            ['phrase' => 'sustainability initiatives', 'category' => 'energy-sustainability'],

            // Startups & VC
            ['phrase' => 'startup funding', 'category' => 'startups-venture-capital'],
            ['phrase' => 'venture capital', 'category' => 'startups-venture-capital'],
            ['phrase' => 'seed funding', 'category' => 'startups-venture-capital'],
            ['phrase' => 'IPO filing', 'category' => 'startups-venture-capital'],
            ['phrase' => 'unicorn startup', 'category' => 'startups-venture-capital'],
            ['phrase' => 'accelerator program', 'category' => 'startups-venture-capital'],
            ['phrase' => 'angel investors', 'category' => 'startups-venture-capital'],
        ];

        foreach ($keywordsData as $keywordData) {
            $category = $categories->where('slug', $keywordData['category'])->first();
            if (!$category) {
                $this->command->warn("Category '{$keywordData['category']}' not found for keyword '{$keywordData['phrase']}'. Skipping.");
                continue;
            }

            $user = $users->random();

            // --- Dynamic selection for geographic_focus (using IDs) ---
            $selectedGeographicFocus = [];
            if (!empty($geographicFocusIds)) {
                $numToSelect = rand(1, min(3, count($geographicFocusIds)));
                if ($numToSelect > 0) {
                    $selectedGeographicFocus = (array) array_rand(array_flip($geographicFocusIds), $numToSelect);
                }
            }

            // --- Dynamic selection for languages (using IDs) ---
            $selectedLanguages = [];
            if (!empty($languageIds)) {
                $numToSelect = rand(1, min(3, count($languageIds)));
                if ($numToSelect > 0) {
                    $selectedLanguages = (array) array_rand(array_flip($languageIds), $numToSelect);
                }
            }

            // --- Dynamic selection for source_preferences (using IDs) ---
            $selectedSourcePreferences = [];
            if (!empty($sourcePreferenceIds)) {
                $numToSelect = rand(1, min(3, count($sourcePreferenceIds)));
                if ($numToSelect > 0) {
                    $selectedSourcePreferences = (array) array_rand(array_flip($sourcePreferenceIds), $numToSelect);
                }
            }

            // --- Dynamic selection for source_exclusions (using IDs) ---
            $selectedSourceExclusions = [];
            if (!empty($sourceExclusionIds)) {
                $numToSelect = rand(1, min(2, count($sourceExclusionIds)));
                if ($numToSelect > 0) {
                    $selectedSourceExclusions = (array) array_rand(array_flip($sourceExclusionIds), $numToSelect);
                }
            }

            $keyword = Keyword::firstOrCreate(
                ['phrase' => $keywordData['phrase']],
                [
                    'category_id' => $category->id,
                    'fetch_frequency' => collect(['hourly', 'daily', 'weekly', 'custom'])->random(),
                    'custom_frequency_hours' => (rand(0, 1) ? rand(1, 24) : null),
                    'data_retention_months' => rand(6, 12),
                    'geographic_focus' => $selectedGeographicFocus,
                    'languages' => $selectedLanguages,
                    'source_preferences' => $selectedSourcePreferences, // Now contains IDs
                    'source_exclusions' => $selectedSourceExclusions,   // Now contains IDs
                    'is_active' => true,
                    'created_by' => $user->id,
                    'service_id' => $user->service_id,  // Assign service_id from user
                    'last_crawled_at' => now()->subHours(rand(1, 24)),
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ]
            );

            // Attach a random subset of general alert conditions to the keyword
            if (!empty($generalAlertConditions)) {
                $numConditionsToAttach = rand(0, min(3, count($generalAlertConditions)));

                if ($numConditionsToAttach > 0) {
                    $selectedConditionIds = (array) array_rand(array_flip($generalAlertConditions), $numConditionsToAttach);
                } else {
                    $selectedConditionIds = [];
                }

                $keyword->alertConditions()->sync($selectedConditionIds);
            }

            // --- Attach a random subset of sources to the keyword ---
            if (!$allSources->isEmpty()) {
                $numSourcesToAttach = rand(1, min(3, $allSources->count()));
                $sourcesToAttach = $allSources->random($numSourcesToAttach)->pluck('id')->toArray();
                $keyword->sources()->sync($sourcesToAttach);
            }
        }

        $this->command->info('Keywords created and associated with alert conditions and sources successfully!');
    }
}
