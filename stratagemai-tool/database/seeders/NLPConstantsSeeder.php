<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\NLPConstant;
use Illuminate\Support\Facades\File;

class NLPConstantsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing NLP constants
        NLPConstant::truncate();
        
        // Load JSON file from crawler directory
        $jsonPath = base_path('../stratagem-crawler-v3.1/data/nlp_constants.json');
        
        if (!File::exists($jsonPath)) {
            $this->command->error("NLP constants JSON file not found at: {$jsonPath}");
            return;
        }
        
        $nlpData = json_decode(File::get($jsonPath), true);
        
        // Seed all categories from the JSON file
        $this->seedAllCategories($nlpData);
        
        $this->command->info('NLP constants seeded successfully!');
    }
    
    private function seedAllCategories(array $nlpData): void
    {
        foreach ($nlpData as $category => $data) {
            if (is_array($data)) {
                // Handle nested structures like semantic_matching
                if ($category === 'semantic_matching' && isset($data['french_translations'])) {
                    $this->seedSemanticMatching($data);
                } else {
                    // For simple categories, store as JSON
                    NLPConstant::create([
                        'category' => $category,
                        'language' => 'en',
                        'key' => 'data',
                        'value' => $data,
                        'description' => "NLP constants for {$category}",
                        'is_active' => true
                    ]);
                }
            }
        }
    }
    
    private function seedSemanticMatching(array $semanticData): void
    {
        // Seed semantic matching main data
        NLPConstant::create([
            'category' => 'semantic_matching',
            'language' => 'en',
            'key' => 'main',
            'value' => $semanticData,
            'description' => 'Semantic matching configuration and translations',
            'is_active' => true
        ]);
        
        // Seed maritime tier translations
        if (isset($semanticData['french_translations']['maritime_tier'])) {
            NLPConstant::create([
                'category' => 'maritime_tier_translations',
                'language' => 'en',
                'key' => 'translations',
                'value' => $semanticData['french_translations']['maritime_tier'],
                'description' => 'Maritime tier translations for semantic matching',
                'is_active' => true
            ]);
        }
        
        // Seed business tier translations
        if (isset($semanticData['french_translations']['business_tier'])) {
            NLPConstant::create([
                'category' => 'business_tier_translations',
                'language' => 'en',
                'key' => 'translations',
                'value' => $semanticData['french_translations']['business_tier'],
                'description' => 'Business tier translations for semantic matching',
                'is_active' => true
            ]);
        }
        
        // Seed general tier translations
        if (isset($semanticData['french_translations']['general_tier'])) {
            NLPConstant::create([
                'category' => 'general_tier_translations',
                'language' => 'en',
                'key' => 'translations',
                'value' => $semanticData['french_translations']['general_tier'],
                'description' => 'General tier translations for semantic matching',
                'is_active' => true
            ]);
        }
        
        // Seed maritime boost terms
        if (isset($semanticData['maritime_boost_terms'])) {
            NLPConstant::create([
                'category' => 'maritime_boost_terms',
                'language' => 'en',
                'key' => 'terms',
                'value' => $semanticData['maritime_boost_terms'],
                'description' => 'Maritime boost terms for semantic matching',
                'is_active' => true
            ]);
        }
        
        // Seed additional maritime context
        if (isset($semanticData['additional_maritime_context'])) {
            NLPConstant::create([
                'category' => 'additional_maritime_context',
                'language' => 'en',
                'key' => 'context',
                'value' => $semanticData['additional_maritime_context'],
                'description' => 'Additional maritime context for TF-IDF training',
                'is_active' => true
            ]);
        }
        
        // Seed thresholds
        if (isset($semanticData['thresholds'])) {
            NLPConstant::create([
                'category' => 'semantic_thresholds',
                'language' => 'en',
                'key' => 'thresholds',
                'value' => $semanticData['thresholds'],
                'description' => 'Semantic matching thresholds and configuration',
                'is_active' => true
            ]);
        }
    }
}