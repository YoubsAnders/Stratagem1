<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Source;
use App\Models\Category;
use App\Models\Keyword;
use App\Models\Competitor;
use Illuminate\Support\Facades\DB;

class SourceRelationshipSeeder extends Seeder
{
    /**
     * Link sources to categories, keywords, and competitors
     */
    public function run(): void
    {
        $this->command->info('Starting Source Relationship Seeder...');
        
        // Get all entities
        $sources = Source::all();
        $categories = Category::all();
        $keywords = Keyword::all();
        $competitors = Competitor::all();
        
        $this->command->info("Found {$sources->count()} sources, {$categories->count()} categories, {$keywords->count()} keywords, {$competitors->count()} competitors");
        
        if ($sources->isEmpty()) {
            $this->command->warn('No sources found! Please run source seeders first.');
            return;
        }
        
        if ($categories->isEmpty() || $keywords->isEmpty() || $competitors->isEmpty()) {
            $this->command->warn('Missing categories, keywords, or competitors! Please run those seeders first.');
            return;
        }
        
        // Clear existing relationships
        DB::table('category_source')->truncate();
        DB::table('keyword_source')->truncate();
        DB::table('competitor_source')->truncate();
        
        $this->linkSourcesToCategories($sources, $categories);
        $this->linkSourcesToKeywords($sources, $keywords);
        $this->linkSourcesToCompetitors($sources, $competitors);
        
        $this->command->info('Source Relationship Seeder completed successfully!');
    }
    
    private function linkSourcesToCategories($sources, $categories)
    {
        $this->command->info('Linking sources to categories...');
        
        // Define category mappings based on source names and types
        $categoryMappings = [
            'port' => ['Port Operations', 'Port Infrastructure', 'Terminal Operations'],
            'maritime' => ['Maritime Logistics', 'Port Operations', 'Shipping Lines'],
            'logistics' => ['Maritime Logistics', 'Supply Chain', 'Trade Facilitation'],
            'news' => ['Media & News', 'Public Information', 'Industry News'],
            'economic' => ['Economic Analysis', 'Market Intelligence', 'Trade Statistics'],
            'finance' => ['Financial Services', 'Economic Analysis', 'Investment'],
            'transport' => ['Transport & Connectivity', 'Maritime Logistics', 'Infrastructure'],
            'africa' => ['Regional Development', 'African Markets', 'Economic Analysis'],
            'cameroon' => ['Cameroon Economy', 'Local Markets', 'Government Policy'],
            'chad' => ['Chad Economy', 'Local Markets', 'Government Policy'],
            'central_african_republic' => ['Central African Economy', 'Local Markets', 'Government Policy'],
            'global' => ['International Trade', 'Global Markets', 'Industry Trends'],
        ];
        
        foreach ($sources as $source) {
            $sourceKeywords = strtolower($source->name . ' ' . $source->base_url);
            $linkedCategories = collect();
            
            // Find matching categories based on keywords
            foreach ($categoryMappings as $keyword => $categoryNames) {
                if (str_contains($sourceKeywords, $keyword)) {
                    foreach ($categoryNames as $categoryName) {
                        $category = $categories->firstWhere('name', $categoryName);
                        if ($category && !$linkedCategories->contains($category->id)) {
                            $linkedCategories->push($category->id);
                        }
                    }
                }
            }
            
            // If no specific matches, add to general categories
            if ($linkedCategories->isEmpty()) {
                $generalCategories = $categories->whereIn('name', [
                    'Industry News', 
                    'Market Intelligence', 
                    'Public Information'
                ])->pluck('id');
                $linkedCategories = $linkedCategories->merge($generalCategories);
            }
            
            // Ensure each source has at least 2-3 categories
            while ($linkedCategories->count() < 3 && $linkedCategories->count() < $categories->count()) {
                $randomCategory = $categories->random();
                if (!$linkedCategories->contains($randomCategory->id)) {
                    $linkedCategories->push($randomCategory->id);
                }
            }
            
            // Attach categories to source
            $source->categories()->attach($linkedCategories->toArray());
        }
        
        $this->command->info("Linked {$sources->count()} sources to categories");
    }
    
    private function linkSourcesToKeywords($sources, $keywords)
    {
        $this->command->info('Linking sources to keywords (only sources not in keyword categories)...');
        
        // Define keyword relevance based on source characteristics
        $keywordMappings = [
            'port' => ['port', 'douala', 'maritime', 'terminal', 'cargo', 'shipping'],
            'news' => ['actualités', 'nouvelles', 'information', 'presse'],
            'economic' => ['économique', 'commerce', 'trade', 'business', 'économie'],
            'africa' => ['africa', 'afrique', 'cemac', 'central africa'],
            'cameroon' => ['cameroon', 'cameroun', 'douala', 'yaoundé'],
            'chad' => ['tchad', 'ndjamena', 'n\'djamena'],
            'central_african_republic' => ['centrafrique', 'bangui'],
            'logistics' => ['logistics', 'transport', 'supply chain', 'freight'],
            'maritime' => ['maritime', 'shipping', 'vessel', 'port', 'harbor'],
        ];
        
        $keywordSourceLinks = 0;
        
        foreach ($keywords as $keyword) {
            // Get the single category that this keyword belongs to
            $keywordCategoryId = $keyword->category_id;
            
            // Get sources that are already linked to this category
            $sourcesInKeywordCategory = collect();
            if ($keywordCategoryId) {
                $sourcesInKeywordCategory = DB::table('category_source')
                    ->where('category_id', $keywordCategoryId)
                    ->pluck('source_id');
            }
            
            $keywordPhrase = strtolower($keyword->phrase);
            $relevantSources = collect();
            
            // Find sources that are NOT in keyword's category but are relevant
            foreach ($sources as $source) {
                // Skip if source is already in keyword's category
                if ($sourcesInKeywordCategory->contains($source->id)) {
                    continue;
                }
                
                $sourceText = strtolower($source->name . ' ' . $source->base_url);
                $relevanceScore = 0;
                
                // Check direct matches
                if (str_contains($sourceText, $keywordPhrase) || str_contains($keywordPhrase, 'douala')) {
                    $relevanceScore += 3;
                }
                
                // Check keyword mappings
                foreach ($keywordMappings as $category => $terms) {
                    if (str_contains($sourceText, $category)) {
                        foreach ($terms as $term) {
                            if (str_contains($keywordPhrase, $term)) {
                                $relevanceScore += 2;
                                break;
                            }
                        }
                    }
                }
                
                // Add sources with relevance
                if ($relevanceScore > 0) {
                    $relevantSources->push([
                        'id' => $source->id,
                        'score' => $relevanceScore
                    ]);
                }
            }
            
            // Sort by relevance and take top sources (limit to avoid too many direct links)
            $topSources = $relevantSources->sortByDesc('score')->take(5)->pluck('id');
            
            if ($topSources->isNotEmpty()) {
                // Attach sources directly to keyword
                $keyword->sources()->attach($topSources->toArray());
                $keywordSourceLinks += $topSources->count();
            }
        }
        
        $this->command->info("Linked {$keywordSourceLinks} direct source-keyword relationships (excluding category-inherited sources)");
    }
    
    private function linkSourcesToCompetitors($sources, $competitors)
    {
        $this->command->info('Linking sources to competitors (only sources not in competitor categories)...');
        
        // Define competitor relevance based on source characteristics
        $competitorMappings = [
            'port' => ['port', 'terminal', 'logistics', 'shipping', 'douala'],
            'logistics' => ['logistics', 'transport', 'shipping', 'freight'],
            'maritime' => ['maritime', 'shipping', 'vessel', 'port'],
            'finance' => ['bank', 'finance', 'investment', 'financial'],
            'technology' => ['tech', 'software', 'digital', 'innovation'],
            'energy' => ['energy', 'oil', 'gas', 'petroleum'],
            'government' => ['ministry', 'government', 'authority', 'commission'],
        ];
        
        $competitorSourceLinks = 0;
        
        foreach ($competitors as $competitor) {
            // Get the single category that this competitor belongs to
            $competitorCategoryId = $competitor->category_id;
            
            // Get sources that are already linked to this category
            $sourcesInCompetitorCategory = collect();
            if ($competitorCategoryId) {
                $sourcesInCompetitorCategory = DB::table('category_source')
                    ->where('category_id', $competitorCategoryId)
                    ->pluck('source_id');
            }
            
            $competitorName = strtolower($competitor->name);
            $relevantSources = collect();
            
            // Find sources that are NOT in competitor's category but are relevant
            foreach ($sources as $source) {
                // Skip if source is already in competitor's category
                if ($sourcesInCompetitorCategory->contains($source->id)) {
                    continue;
                }
                
                $sourceText = strtolower($source->name . ' ' . $source->base_url);
                $relevanceScore = 0;
                
                // Check if source mentions competitor directly
                if (str_contains($sourceText, $competitorName) || str_contains($competitorName, 'douala')) {
                    $relevanceScore += 3;
                }
                
                // Check competitor mappings
                foreach ($competitorMappings as $category => $terms) {
                    if (str_contains($sourceText, $category)) {
                        foreach ($terms as $term) {
                            if (str_contains($competitorName, $term)) {
                                $relevanceScore += 2;
                                break;
                            }
                        }
                    }
                }
                
                // Add sources with relevance
                if ($relevanceScore > 0) {
                    $relevantSources->push([
                        'id' => $source->id,
                        'score' => $relevanceScore
                    ]);
                }
            }
            
            // Sort by relevance and take top sources (limit to avoid too many direct links)
            $topSources = $relevantSources->sortByDesc('score')->take(3)->pluck('id');
            
            if ($topSources->isNotEmpty()) {
                // Attach sources directly to competitor
                $competitor->sources()->attach($topSources->toArray());
                $competitorSourceLinks += $topSources->count();
            }
        }
        
        $this->command->info("Linked {$competitorSourceLinks} direct source-competitor relationships (excluding category-inherited sources)");
    }
}
