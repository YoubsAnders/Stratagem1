<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Competitor;
use App\Models\Category;
use App\Models\User;
use App\Models\AlertCondition;
use App\Models\Source;
use Carbon\Carbon;

class PortDoualaCompetitorSeeder extends Seeder
{
    /**
     * Strategic Competitors for Port Autonome de Douala Monitoring
     */
    public function run(): void
    {
        $users = User::all();
        $categories = Category::all();
        $allSources = Source::all();

        if ($users->isEmpty() || $categories->isEmpty()) {
            $this->command->warn('Users and Categories must be seeded first!');
            return;
        }

        if ($allSources->isEmpty()) {
            $this->command->warn('Sources must be seeded first! Skipping source attachment for Competitors.');
        }

        $generalAlertConditions = AlertCondition::pluck('id')->toArray();

        $portDoualaCompetitors = [
            // Competitors from competitor_keyword_category.yml
            [
                'name' => 'Port Autonome de Kribi (PAK)',
                'website' => 'https://www.pak.cm',
                'category' => 'concurrents-ecosysteme-regional',
                'industry' => 'Port Operations',
                'description' => 'Cameroon\'s deep-water port, primary competitor to Douala',
                'social_media' => [
                    'twitter' => '@PortKribi',
                    'linkedin' => 'company/port-autonome-de-kribi',
                ],
                'products' => ['Deep-water Port', 'Container Terminal', 'Bulk Cargo', 'Mineral Export'],
                'key_personnel' => ['Port Director', 'Operations Manager'],
                'priority' => 'critical',
            ],
            [
                'name' => 'Ports de Guinée Équatoriale (Malabo/Bata)',
                'website' => 'https://www.guinea-equatorial.com',
                'category' => 'concurrents-ecosysteme-regional',
                'industry' => 'Port Operations',
                'description' => 'Equatorial Guinea\'s main ports, regional competitors',
                'social_media' => [
                    'twitter' => '@PortMalabo',
                    'linkedin' => 'company/ports-guinea-equatorial',
                ],
                'products' => ['Container Terminal', 'Oil Terminal', 'General Cargo'],
                'key_personnel' => ['Port Authority Director'],
                'priority' => 'high',
            ],
            [
                'name' => 'Douanes Cameroun',
                'website' => 'https://www.douanes.cm',
                'category' => 'concurrents-ecosysteme-regional',
                'industry' => 'Customs & Border Control',
                'description' => 'Cameroon\'s customs authority',
                'social_media' => [
                    'twitter' => '@DouanesCameroun',
                    'linkedin' => 'company/douanes-cameroun',
                ],
                'products' => ['Customs Services', 'Border Control', 'Trade Facilitation'],
                'key_personnel' => ['Director General', 'Operations Manager'],
                'priority' => 'high',
            ],
            [
                'name' => 'ARMP/Min. Marchés publics (PPP/travaux)',
                'website' => 'https://www.armp.cm',
                'category' => 'concurrents-ecosysteme-regional',
                'industry' => 'Public Procurement',
                'description' => 'Cameroon\'s public procurement authority',
                'social_media' => [
                    'twitter' => '@ARMPCameroun',
                    'linkedin' => 'company/armp-cameroun',
                ],
                'products' => ['Public Procurement', 'PPP Management', 'Infrastructure Projects'],
                'key_personnel' => ['Director General', 'Procurement Manager'],
                'priority' => 'normal',
            ],
            [
                'name' => 'Autorités fluviales',
                'website' => 'https://www.cameroun.gov.cm',
                'category' => 'concurrents-ecosysteme-regional',
                'industry' => 'River Authority',
                'description' => 'Cameroon\'s river navigation authority',
                'social_media' => [
                    'twitter' => '@AutoritesFluviales',
                    'linkedin' => 'company/autorites-fluviales-cameroun',
                ],
                'products' => ['River Navigation', 'Waterway Management', 'Transport Regulation'],
                'key_personnel' => ['Director', 'Navigation Manager'],
                'priority' => 'normal',
            ],
            [
                'name' => 'Office National des Transports - Centrafrique',
                'website' => 'https://www.centrafrique-presse.com',
                'category' => 'concurrents-ecosysteme-regional',
                'industry' => 'Transport & Logistics',
                'description' => 'RCA national transport office (fictif pour surveillance)',
                'social_media' => [
                    'twitter' => '@ONT_CAR',
                    'linkedin' => 'company/ont-centrafrique',
                ],
                'products' => ['Road Freight', 'Transit Services', 'Logistics'],
                'key_personnel' => ['Director General', 'Operations Manager'],
                'priority' => 'high',
            ],
            [
                'name' => 'Direction Générale des Transports - Tchad',
                'website' => 'https://www.tchadinfos.com',
                'category' => 'concurrents-ecosysteme-regional',
                'industry' => 'Transport & Logistics',
                'description' => 'Tchad national transport authority (fictif pour surveillance)',
                'social_media' => [
                    'twitter' => '@DGT_Tchad',
                    'linkedin' => 'company/dgt-tchad',
                ],
                'products' => ['Road Freight', 'Transit', 'Cross-border Logistics'],
                'key_personnel' => ['Director General', 'Transport Policy Director'],
                'priority' => 'high',
            ],
            [
                'name' => 'Port Autonome de Lomé',
                'website' => 'https://www.togo-port.net',
                'category' => 'concurrents-ecosysteme-regional',
                'industry' => 'Port Operations',
                'description' => 'Togo\'s main port, regional competitor',
                'social_media' => [
                    'twitter' => '@PortLome',
                    'linkedin' => 'company/port-autonome-lome',
                ],
                'products' => ['Container Terminal', 'Transit Services', 'Regional Hub'],
                'key_personnel' => ['Port Director', 'Operations Manager'],
                'priority' => 'high',
            ],
        ];

        foreach ($portDoualaCompetitors as $competitorData) {
            // Find category by slug
            $categorySlug = $competitorData['category'];
            $category = $categories->where('slug', $categorySlug)->first();
            
            if (!$category) {
                $this->command->warn("Category with slug '{$categorySlug}' not found for competitor '{$competitorData['name']}'");
                continue;
            }

            // Create competitor
            $competitor = Competitor::firstOrCreate([
                'name' => $competitorData['name'],
                
            ], [
                'website' => $competitorData['website'] ?? null,
                'category_id' => $category->id,
                'relationship_type' => $this->determineRelationshipType($competitorData['category'], $competitorData['industry']),
                'fetch_frequency' => $this->getFetchFrequency($competitorData['priority']),
                'custom_frequency_hours' => null,
                'data_retention_months' => 12,
                'social_media_handles' => json_encode($competitorData['social_media'] ?? []),
                'key_products_services' => json_encode($competitorData['products'] ?? []),
                'industry' => $competitorData['industry'] ?? null,
                'track_financial_info' => in_array($competitorData['priority'], ['critical', 'high']),
                'key_personnel' => json_encode($competitorData['key_personnel'] ?? []),
                'send_alerts' => true,
                'alert_conditions' => json_encode($this->getCompetitorAlertConditions($competitorData['priority'])),
                'alert_channels' => json_encode(['email', 'dashboard']),
                'is_active' => true,
                'last_crawled_at' => null,
                'next_crawl_at' => Carbon::now()->addHour(),
                'priority' => $competitorData['priority'],
                'created_by' => $users->random()->id,
                'service_id' => null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);

            // Assign relevant sources based on competitor website
            if (!$allSources->isEmpty()) {
                $relevantSourceIds = $this->getRelevantSources($allSources, $competitorData);
                
                if (!empty($relevantSourceIds)) {
                    $competitor->sources()->sync($relevantSourceIds);
                    $this->command->info("  Assigned " . count($relevantSourceIds) . " relevant sources to {$competitorData['name']}");
                    
                    // Show which sources were assigned
                    $assignedSources = $allSources->whereIn('id', $relevantSourceIds);
                    foreach ($assignedSources as $source) {
                        $this->command->info("    - {$source->name} ({$source->base_url})");
                    }
                } else {
                    $this->command->warn("  No matching sources found for {$competitorData['name']} website: {$competitorData['website']}");
                }
            }
        }

        $this->command->info('Port Douala Competitor Seeder completed! Added 6 strategic competitors from competitor_keyword_category.yml for comprehensive port monitoring.');
    }

    /**
     * Determine relationship type based on category and industry
     */
    private function determineRelationshipType($category, $industry): string
    {
        // Strategic partners
        if (strpos($category, 'investment') !== false || 
            strpos($category, 'international-partnerships') !== false ||
            strpos($industry, 'Development') !== false ||
            strpos($category, 'sustainability') !== false ||
            strpos($category, 'port-technology') !== false ||
            strpos($industry, 'Technology') !== false) {
            return 'partner';
        }
        
        // Everyone else is a competitor
        return 'competitor';
    }

    /**
     * Get fetch frequency based on priority
     */
    private function getFetchFrequency($priority): string
    {
        return match($priority) {
            'critical' => 'hourly',
            'high' => 'daily',
            'normal' => 'weekly',
            'low' => 'weekly',
            default => 'daily'
        };
    }

    /**
     * Get alert conditions for competitors based on priority
     */
    private function getCompetitorAlertConditions($priority): array
    {
        $conditions = ['new_announcements', 'partnership_changes', 'market_moves'];
        
        if ($priority === 'critical') {
            $conditions[] = 'immediate_alerts';
            $conditions[] = 'financial_changes';
            $conditions[] = 'strategic_developments';
        } elseif ($priority === 'high') {
            $conditions[] = 'significant_changes';
            $conditions[] = 'competitive_actions';
        }
        
        return $conditions;
    }

    /**
     * Get relevant sources for each competitor based on their website
     */
    private function getRelevantSources($allSources, $competitorData): array
    {
        $relevantSources = [];
        $competitorWebsite = $competitorData['website'] ?? '';
        
        if (empty($competitorWebsite)) {
            return $relevantSources;
        }

        // Extract domain from competitor website
        $competitorDomain = $this->extractDomainFromUrl($competitorWebsite);
        
        if (empty($competitorDomain)) {
            return $relevantSources;
        }

        // Find sources that match the competitor's website domain
        $matchingSources = $allSources->filter(function ($source) use ($competitorDomain) {
            $sourceUrl = $source->base_url ?? '';
            
            // Skip sources without URLs
            if (empty($sourceUrl)) {
                return false;
            }
            
            $sourceDomain = $this->extractDomainFromUrl($sourceUrl);
            
            // Direct domain match
            if ($sourceDomain === $competitorDomain) {
                return true;
            }

            return false;
        });

        // Return matching source IDs
        return $matchingSources->pluck('id')->toArray();
    }

    /**
     * Extract domain from URL
     */
    private function extractDomainFromUrl(string $url): string
    {
        // Remove protocol
        $url = preg_replace('/^https?:\/\//', '', $url);
        
        // Remove www prefix
        $url = preg_replace('/^www\./', '', $url);
        
        // Extract domain (everything before first slash)
        $domain = explode('/', $url)[0];
        
        return strtolower($domain);
    }
}
