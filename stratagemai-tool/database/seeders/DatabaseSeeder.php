<?php

namespace Database\Seeders;

use App\Models\SourceCategory;
use Illuminate\Database\Seeder;
use Database\Seeders\AlertConditionsSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // Core system seeders
            PermissionSeeder::class,
            RoleSeeder::class,
            PortDoualaServiceSeeder::class,
            UserSeeder::class,

            // Feature seeders
            PortDoualaStrategicCategorySeeder::class,

            // Configuration seeders
            SourceCategorySeeder::class,
            GeographicFocusSeeder::class,
            LanguageSeeder::class,
            SourcePreferenceSeeder::class,
            SourceExclusionSeeder::class,
            AlertConditionsSeeder::class,

            // Data seeders
            ComprehensiveSourceSeeder::class,
            CompetitorGoogleRSSSeeder::class,
            PortDoualaGoogleNewsSeeder::class,
            // KeywordSeeder::class,
            // CompetitorSeeder::class,
            PortDoualaKeywordSeeder::class,
            CountryPoliticalKeywordsSeeder::class,
            PortDoualaCompetitorSeeder::class,
         
            SourceRelationshipSeeder::class,
            // CapturedInformationSeeder::class,
            AlertSeeder::class,
            DataShareSeeder::class,
            NLPConstantsSeeder::class,
            ComprehensiveCrawlerConfigSeeder::class,
            
        ]);
    }
}
