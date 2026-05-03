<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Keyword;
use App\Models\Category;
use App\Models\User;
use App\Models\Source;
use App\Models\GeographicFocus;
use Carbon\Carbon;

class PortDoualaKeywordSeeder extends Seeder
{
    /**
     * Strategic Keywords for Port Autonome de Douala Monitoring
     * Updated with more generic terms for better crawling efficiency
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
            $this->command->warn('Sources must be seeded first! Skipping source attachment for Keywords.');
        }

        $portDoualaKeywords = [
            // Keywords from competitor_keyword_category.yml - Institutions & Port Autonome
            ['phrase' => 'Port Autonome', 'category' => 'institutions-port-autonome', 'priority' => 'critical'],
            ['phrase' => 'Directeur Général Port', 'category' => 'institutions-port-autonome', 'priority' => 'high'],
            ['phrase' => 'Cyrus Ngo', 'category' => 'institutions-port-autonome', 'priority' => 'high'],
            ['phrase' => 'Conseil d\'Administration Port', 'category' => 'institutions-port-autonome', 'priority' => 'high'],
            ['phrase' => 'Division Accueil Protocole Facilitation', 'category' => 'institutions-port-autonome', 'priority' => 'normal'],
            ['phrase' => 'Régie du Terminal à Conteneurs', 'category' => 'institutions-port-autonome', 'priority' => 'high'],
            ['phrase' => 'Régie du Dragage', 'category' => 'institutions-port-autonome', 'priority' => 'high'],
            ['phrase' => 'Régie du Patrimoine Immobilier', 'category' => 'institutions-port-autonome', 'priority' => 'normal'],

            // Conventions, accords & partenariats
            ['phrase' => 'Convention Port', 'category' => 'conventions-accords-partenariats', 'priority' => 'high'],
            ['phrase' => 'Mémorandum d\'Entente Port', 'category' => 'conventions-accords-partenariats', 'priority' => 'high'],
            ['phrase' => 'MOU Port', 'category' => 'conventions-accords-partenariats', 'priority' => 'high'],
            ['phrase' => 'Protocole d\'accord Port', 'category' => 'conventions-accords-partenariats', 'priority' => 'high'],
            ['phrase' => 'Accords bilatéraux Port', 'category' => 'conventions-accords-partenariats', 'priority' => 'high'],
            ['phrase' => 'Partenariat stratégique Port', 'category' => 'conventions-accords-partenariats', 'priority' => 'high'],
            ['phrase' => 'PPP Port', 'category' => 'conventions-accords-partenariats', 'priority' => 'high'],
            ['phrase' => 'Partenariat Public Privé', 'category' => 'conventions-accords-partenariats', 'priority' => 'high'],
            ['phrase' => 'BOT Port Douala', 'category' => 'conventions-accords-partenariats', 'priority' => 'high'],
            ['phrase' => 'DBFOM Port Douala', 'category' => 'conventions-accords-partenariats', 'priority' => 'high'],
            ['phrase' => 'Joint-venture Port', 'category' => 'conventions-accords-partenariats', 'priority' => 'normal'],
            ['phrase' => 'Concession Port', 'category' => 'conventions-accords-partenariats', 'priority' => 'high'],
            ['phrase' => 'Gestion déléguée terminal Port', 'category' => 'conventions-accords-partenariats', 'priority' => 'normal'],

            // Activités portuaires
            ['phrase' => 'Terminal à conteneurs Douala', 'category' => 'activites-portuaires', 'priority' => 'critical'],
            ['phrase' => 'Douala container terminal', 'category' => 'activites-portuaires', 'priority' => 'critical'],
            ['phrase' => 'Conteneur Port', 'category' => 'activites-portuaires', 'priority' => 'high'],
            ['phrase' => 'TEU Port', 'category' => 'activites-portuaires', 'priority' => 'high'],
            ['phrase' => 'Statistiques conteneurs Port', 'category' => 'activites-portuaires', 'priority' => 'high'],
            ['phrase' => 'Manutention Port', 'category' => 'activites-portuaires', 'priority' => 'high'],
            ['phrase' => 'Stevedoring Douala', 'category' => 'activites-portuaires', 'priority' => 'normal'],
            ['phrase' => 'Grues Port', 'category' => 'activites-portuaires', 'priority' => 'normal'],
            ['phrase' => 'Dragage Douala', 'category' => 'activites-portuaires', 'priority' => 'high'],
            ['phrase' => 'Bathymétrie Port', 'category' => 'activites-portuaires', 'priority' => 'normal'],
            ['phrase' => 'Désensablement Wouri', 'category' => 'activites-portuaires', 'priority' => 'normal'],
            ['phrase' => 'Balisage port Douala', 'category' => 'activites-portuaires', 'priority' => 'normal'],
            ['phrase' => 'Navire Port', 'category' => 'activites-portuaires', 'priority' => 'high'],
            ['phrase' => 'Trafic maritime Douala', 'category' => 'activites-portuaires', 'priority' => 'high'],
            ['phrase' => 'Escale Douala', 'category' => 'activites-portuaires', 'priority' => 'high'],
            ['phrase' => 'Tonnage port Douala', 'category' => 'activites-portuaires', 'priority' => 'high'],
            ['phrase' => 'Armateurs Port', 'category' => 'activites-portuaires', 'priority' => 'normal'],
            ['phrase' => 'Douane Port', 'category' => 'activites-portuaires', 'priority' => 'high'],

            // Statistiques & rapports
            ['phrase' => 'Statistiques port Douala', 'category' => 'statistiques-rapports', 'priority' => 'high'],
            ['phrase' => 'Rapport annuel Port', 'category' => 'statistiques-rapports', 'priority' => 'high'],
            ['phrase' => 'Performance Port', 'category' => 'statistiques-rapports', 'priority' => 'high'],
            ['phrase' => 'Indicateurs portuaires Douala', 'category' => 'statistiques-rapports', 'priority' => 'high'],
            ['phrase' => 'Volume marchandises Douala', 'category' => 'statistiques-rapports', 'priority' => 'high'],
            ['phrase' => 'Trafic conteneurisé Port', 'category' => 'statistiques-rapports', 'priority' => 'high'],
            ['phrase' => 'Flux import export Port', 'category' => 'statistiques-rapports', 'priority' => 'high'],
            ['phrase' => 'Corridor Douala–Bangui', 'category' => 'statistiques-rapports', 'priority' => 'high'],
            ['phrase' => 'Corridor Douala–N\'Djamena', 'category' => 'statistiques-rapports', 'priority' => 'high'],
            ['phrase' => 'Surcoûts logistiques Port', 'category' => 'statistiques-rapports', 'priority' => 'normal'],
            ['phrase' => 'Rendement terminal Port', 'category' => 'statistiques-rapports', 'priority' => 'high'],

            // Concurrence & benchmarking
            ['phrase' => 'Port Autonome de Kribi', 'category' => 'concurrence-benchmarking', 'priority' => 'critical'],
            ['phrase' => 'PAK', 'category' => 'concurrence-benchmarking', 'priority' => 'critical'],
            ['phrase' => 'Port de Malabo', 'category' => 'concurrence-benchmarking', 'priority' => 'high'],
            ['phrase' => 'Port de Bata', 'category' => 'concurrence-benchmarking', 'priority' => 'high'],
            ['phrase' => 'Port Guinée Équatoriale', 'category' => 'concurrence-benchmarking', 'priority' => 'high'],
            ['phrase' => 'Compétition portuaire Cameroun', 'category' => 'concurrence-benchmarking', 'priority' => 'high'],
            ['phrase' => 'Comparaison Port Kribi', 'category' => 'concurrence-benchmarking', 'priority' => 'high'],
            ['phrase' => 'Trafic détourné Kribi', 'category' => 'concurrence-benchmarking', 'priority' => 'high'],

            // Pays enclavés utilisateurs du Port
            ['phrase' => 'Tchad Douala port', 'category' => 'pays-enclaves-utilisateurs-port', 'priority' => 'high'],
            ['phrase' => 'N\'Djamena Douala corridor', 'category' => 'pays-enclaves-utilisateurs-port', 'priority' => 'high'],
            ['phrase' => 'Centrafrique Douala port', 'category' => 'pays-enclaves-utilisateurs-port', 'priority' => 'high'],
            ['phrase' => 'Bangui Douala corridor', 'category' => 'pays-enclaves-utilisateurs-port', 'priority' => 'high'],
            ['phrase' => 'Accès maritime Tchad', 'category' => 'pays-enclaves-utilisateurs-port', 'priority' => 'normal'],
            ['phrase' => 'Accès maritime Centrafrique', 'category' => 'pays-enclaves-utilisateurs-port', 'priority' => 'normal'],
            ['phrase' => 'Surcoûts transport Douala Bangui', 'category' => 'pays-enclaves-utilisateurs-port', 'priority' => 'normal'],
            ['phrase' => 'Approvisionnement Centrafrique via Douala', 'category' => 'pays-enclaves-utilisateurs-port', 'priority' => 'normal'],

            // Finances & développement
            ['phrase' => 'Investissements Port', 'category' => 'finances-developpement', 'priority' => 'high'],
            ['phrase' => 'Développement portuaire Douala', 'category' => 'finances-developpement', 'priority' => 'high'],
            ['phrase' => 'Extension port Douala', 'category' => 'finances-developpement', 'priority' => 'high'],
            ['phrase' => 'Modernisation Port', 'category' => 'finances-developpement', 'priority' => 'high'],
            ['phrase' => 'Projet d\'infrastructures Port', 'category' => 'finances-developpement', 'priority' => 'high'],
            ['phrase' => 'Financement Port', 'category' => 'finances-developpement', 'priority' => 'high'],
            ['phrase' => 'Bailleurs Port', 'category' => 'finances-developpement', 'priority' => 'normal'],
            ['phrase' => 'Banque Mondiale Port Douala', 'category' => 'finances-developpement', 'priority' => 'high'],
            ['phrase' => 'Banque Africaine de Développement', 'category' => 'finances-developpement', 'priority' => 'high'],

            // Sécurité & réglementation
            ['phrase' => 'ISPS Code Port', 'category' => 'securite-reglementation', 'priority' => 'high'],
            ['phrase' => 'Sécurité portuaire Douala', 'category' => 'securite-reglementation', 'priority' => 'high'],
            ['phrase' => 'Contrôle accès port Douala', 'category' => 'securite-reglementation', 'priority' => 'normal'],
            ['phrase' => 'Surveillance Port', 'category' => 'securite-reglementation', 'priority' => 'normal'],
            ['phrase' => 'Douanes Cameroun Port', 'category' => 'securite-reglementation', 'priority' => 'high'],
            ['phrase' => 'Inspection portuaire Douala', 'category' => 'securite-reglementation', 'priority' => 'normal'],

            // Ports concurrents & régionaux
            ['phrase' => 'Port Autonome de Lomé', 'category' => 'ports-concurrents-regionaux', 'priority' => 'high'],
            ['phrase' => 'PAL', 'category' => 'ports-concurrents-regionaux', 'priority' => 'high'],
            ['phrase' => 'Port de Lomé conteneurs', 'category' => 'ports-concurrents-regionaux', 'priority' => 'high'],
            ['phrase' => 'Terminal à conteneurs Lomé', 'category' => 'ports-concurrents-regionaux', 'priority' => 'high'],
            ['phrase' => 'Togo terminal', 'category' => 'ports-concurrents-regionaux', 'priority' => 'normal'],
            ['phrase' => 'MSC Lomé', 'category' => 'ports-concurrents-regionaux', 'priority' => 'normal'],
            ['phrase' => 'Trafic maritime Lomé', 'category' => 'ports-concurrents-regionaux', 'priority' => 'normal'],
            ['phrase' => 'Concurrence Lomé Douala', 'category' => 'ports-concurrents-regionaux', 'priority' => 'high'],
            ['phrase' => 'Port Lomé hub régional', 'category' => 'ports-concurrents-regionaux', 'priority' => 'normal'],
            ['phrase' => 'Port Lomé extension', 'category' => 'ports-concurrents-regionaux', 'priority' => 'normal'],
            ['phrase' => 'Port Lomé investissements', 'category' => 'ports-concurrents-regionaux', 'priority' => 'normal'],

            // Femmes & secteur maritime
            ['phrase' => 'Femme maritime Cameroun', 'category' => 'femmes-secteur-maritime', 'priority' => 'normal'],
            ['phrase' => 'Femmes dans le secteur portuaire', 'category' => 'femmes-secteur-maritime', 'priority' => 'normal'],
            ['phrase' => 'Promotion femme maritime Douala', 'category' => 'femmes-secteur-maritime', 'priority' => 'normal'],
            ['phrase' => 'Leadership féminin Port', 'category' => 'femmes-secteur-maritime', 'priority' => 'normal'],
            ['phrase' => 'Association des femmes maritimes', 'category' => 'femmes-secteur-maritime', 'priority' => 'normal'],
            ['phrase' => 'Women in Maritime Africa', 'category' => 'femmes-secteur-maritime', 'priority' => 'normal'],
            ['phrase' => 'Femmes logistique portuaire Douala', 'category' => 'femmes-secteur-maritime', 'priority' => 'normal'],
            ['phrase' => 'Gender equality maritime Cameroon', 'category' => 'femmes-secteur-maritime', 'priority' => 'normal'],
            ['phrase' => 'Port femmes leadership', 'category' => 'femmes-secteur-maritime', 'priority' => 'normal'],

            // Contexte social & politique autour du Port
            ['phrase' => 'Sabotage Port Douala', 'category' => 'contexte-social-politique-port', 'priority' => 'high'],
            ['phrase' => 'Grève Port', 'category' => 'contexte-social-politique-port', 'priority' => 'high'],
            ['phrase' => 'Blocage Port', 'category' => 'contexte-social-politique-port', 'priority' => 'high'],
            ['phrase' => 'Manifestation Douala port', 'category' => 'contexte-social-politique-port', 'priority' => 'high'],
            ['phrase' => 'Corruption Port', 'category' => 'contexte-social-politique-port', 'priority' => 'high'],
            ['phrase' => 'Fraude Port', 'category' => 'contexte-social-politique-port', 'priority' => 'high'],
            ['phrase' => 'Litige portuaire Douala', 'category' => 'contexte-social-politique-port', 'priority' => 'normal'],
            ['phrase' => 'Conflit Port', 'category' => 'contexte-social-politique-port', 'priority' => 'high'],
            ['phrase' => 'Procès Port', 'category' => 'contexte-social-politique-port', 'priority' => 'normal'],
            ['phrase' => 'Justice port Douala', 'category' => 'contexte-social-politique-port', 'priority' => 'normal'],
            ['phrase' => 'Arrestation Port', 'category' => 'contexte-social-politique-port', 'priority' => 'normal'],
            ['phrase' => 'Enquête Port Douala', 'category' => 'contexte-social-politique-port', 'priority' => 'normal'],
            ['phrase' => 'Criminalité portuaire Cameroun', 'category' => 'contexte-social-politique-port', 'priority' => 'normal'],
            ['phrase' => 'Accidents port Douala', 'category' => 'contexte-social-politique-port', 'priority' => 'high'],
            ['phrase' => 'Explosion port Douala', 'category' => 'contexte-social-politique-port', 'priority' => 'high'],
            ['phrase' => 'Sabotage infrastructures portuaires Douala', 'category' => 'contexte-social-politique-port', 'priority' => 'high'],

            // Relations internationales & diplomatie
            ['phrase' => 'Partenariat Douala Kribi Lomé', 'category' => 'relations-internationales-diplomatie', 'priority' => 'high'],
            ['phrase' => 'Coopération Cameroun Togo maritime', 'category' => 'relations-internationales-diplomatie', 'priority' => 'normal'],
            ['phrase' => 'Corridor Douala Tchad Centrafrique', 'category' => 'relations-internationales-diplomatie', 'priority' => 'high'],
            ['phrase' => 'Accords internationaux Port', 'category' => 'relations-internationales-diplomatie', 'priority' => 'high'],
            ['phrase' => 'Douala agreements port', 'category' => 'relations-internationales-diplomatie', 'priority' => 'normal'],
            ['phrase' => 'Douala regional hub', 'category' => 'relations-internationales-diplomatie', 'priority' => 'high'],
            ['phrase' => 'Port coopération Chine', 'category' => 'relations-internationales-diplomatie', 'priority' => 'normal'],
            ['phrase' => 'Investisseurs étrangers port Douala', 'category' => 'relations-internationales-diplomatie', 'priority' => 'normal'],
            ['phrase' => 'Accords bilatéraux port Douala', 'category' => 'relations-internationales-diplomatie', 'priority' => 'normal'],
            ['phrase' => 'Concessions internationales Port', 'category' => 'relations-internationales-diplomatie', 'priority' => 'normal'],

            // Économie & compétitivité
            ['phrase' => 'Tarifs port Douala', 'category' => 'economie-competitivite', 'priority' => 'high'],
            ['phrase' => 'Frais portuaires Port', 'category' => 'economie-competitivite', 'priority' => 'high'],
            ['phrase' => 'Congestion portuaire Douala', 'category' => 'economie-competitivite', 'priority' => 'high'],
            ['phrase' => 'Délai dédouanement Douala', 'category' => 'economie-competitivite', 'priority' => 'high'],
            ['phrase' => 'Surcoûts Port', 'category' => 'economie-competitivite', 'priority' => 'normal'],
            ['phrase' => 'Blocage conteneurs Port', 'category' => 'economie-competitivite', 'priority' => 'high'],
            ['phrase' => 'Efficacité logistique Douala', 'category' => 'economie-competitivite', 'priority' => 'high'],
            ['phrase' => 'Indice performance portuaire Douala', 'category' => 'economie-competitivite', 'priority' => 'high'],
            ['phrase' => 'Douala port ranking Africa', 'category' => 'economie-competitivite', 'priority' => 'high'],
            ['phrase' => 'Performance logistique Cameroun', 'category' => 'economie-competitivite', 'priority' => 'high'],

            // Infrastructures & projets
            ['phrase' => 'Extension portuaire Douala', 'category' => 'infrastructures-projets', 'priority' => 'high'],
            ['phrase' => 'Travaux modernisation Douala port', 'category' => 'infrastructures-projets', 'priority' => 'high'],
            ['phrase' => 'Dragage port Douala', 'category' => 'infrastructures-projets', 'priority' => 'high'],
            ['phrase' => 'Rénovation quai Douala', 'category' => 'infrastructures-projets', 'priority' => 'normal'],
            ['phrase' => 'Terminal pétrole Douala', 'category' => 'infrastructures-projets', 'priority' => 'high'],
            ['phrase' => 'Infrastructures logistiques Port', 'category' => 'infrastructures-projets', 'priority' => 'high'],
            ['phrase' => 'Zones logistiques port Douala', 'category' => 'infrastructures-projets', 'priority' => 'normal'],
            ['phrase' => 'Douala port master plan', 'category' => 'infrastructures-projets', 'priority' => 'high'],
            ['phrase' => 'Projet modernisation portuaire Douala', 'category' => 'infrastructures-projets', 'priority' => 'high'],
            ['phrase' => 'Zone franche portuaire Douala', 'category' => 'infrastructures-projets', 'priority' => 'normal'],
            ['phrase' => 'Douala industrial port area', 'category' => 'infrastructures-projets', 'priority' => 'normal'],

            // Environnement & sécurité
            ['phrase' => 'Pollution maritime Douala', 'category' => 'environnement-securite', 'priority' => 'high'],
            ['phrase' => 'Déchets port Douala', 'category' => 'environnement-securite', 'priority' => 'normal'],
            ['phrase' => 'Impact environnemental port Douala', 'category' => 'environnement-securite', 'priority' => 'high'],
            ['phrase' => 'Sécurité portuaire Douala', 'category' => 'environnement-securite', 'priority' => 'high'],
            ['phrase' => 'ISPS Code Douala', 'category' => 'environnement-securite', 'priority' => 'high'],
            ['phrase' => 'Inspection sécurité Port', 'category' => 'environnement-securite', 'priority' => 'normal'],
            ['phrase' => 'Accidents navires Douala', 'category' => 'environnement-securite', 'priority' => 'high'],
            ['phrase' => 'Risques incendie port Douala', 'category' => 'environnement-securite', 'priority' => 'normal'],
            ['phrase' => 'Gestion crise maritime Douala', 'category' => 'environnement-securite', 'priority' => 'normal'],
            ['phrase' => 'Maritime safety Douala', 'category' => 'environnement-securite', 'priority' => 'normal'],

            // Innovation & digitalisation
            ['phrase' => 'Digitalisation Port', 'category' => 'innovation-digitalisation', 'priority' => 'high'],
            ['phrase' => 'Port community system Douala', 'category' => 'innovation-digitalisation', 'priority' => 'normal'],
            ['phrase' => 'Smart port Douala', 'category' => 'innovation-digitalisation', 'priority' => 'high'],
            ['phrase' => 'Innovation technologique Port', 'category' => 'innovation-digitalisation', 'priority' => 'high'],
            ['phrase' => 'Traçabilité conteneurs Douala', 'category' => 'innovation-digitalisation', 'priority' => 'normal'],
            ['phrase' => 'Douala smart logistics', 'category' => 'innovation-digitalisation', 'priority' => 'normal'],
            ['phrase' => 'Port blockchain logistics', 'category' => 'innovation-digitalisation', 'priority' => 'normal'],
            ['phrase' => 'Automatisation Port', 'category' => 'innovation-digitalisation', 'priority' => 'normal'],
            ['phrase' => 'E-port Douala', 'category' => 'innovation-digitalisation', 'priority' => 'normal'],
        ];

        foreach ($portDoualaKeywords as $keywordData) {
            // Find category by slug
            $categorySlug = $keywordData['category'];
            $category = $categories->where('slug', $categorySlug)->first();
            
            if (!$category) {
                $this->command->warn("Category with slug '{$categorySlug}' not found for keyword '{$keywordData['phrase']}'");
                continue;
            }

            // Determine fetch frequency based on priority
            $fetchFrequency = match($keywordData['priority']) {
                'critical' => 'hourly',
                'high' => 'daily',
                'normal' => 'weekly',
                'low' => 'weekly',
                default => 'daily'
            };

            // Create keyword
            $defaultCountryCodes = ['CM', 'CF', 'TD'];
            $geographicFocusIds = $this->getGeographicFocusIds($defaultCountryCodes);

            $keyword = Keyword::firstOrCreate([
                'phrase' => $keywordData['phrase'],
               
            ], [
                'category_id' => $category->id,
                'fetch_frequency' => $fetchFrequency,
                'custom_frequency_hours' => null,
                'data_retention_months' => 12,
                'geographic_focus' => json_encode($geographicFocusIds),
                'languages' => json_encode(['french', 'english']),
                'source_preferences' => json_encode($this->getSourcePreferences($keywordData)),
                'source_exclusions' => json_encode([]),
                'send_alerts' => true,
                'alert_conditions' => json_encode($this->getAlertConditions($keywordData['priority'])),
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

            // Map sources to categories based on keyword context
            if (!$allSources->isEmpty()) {
                $relevantSourceIds = $this->getRelevantSources($allSources, $keywordData);
                
                if (!empty($relevantSourceIds)) {
                    // Attach sources to the keyword directly
                    $keyword->sources()->sync($relevantSourceIds);
                    $this->command->info("  Assigned " . count($relevantSourceIds) . " relevant sources to keyword: {$keywordData['phrase']}");
                    
                    // Show which sources were assigned
                    $assignedSources = $allSources->whereIn('id', $relevantSourceIds);
                    foreach ($assignedSources as $source) {
                        $this->command->info("    - {$source->name} ({$source->base_url})");
                    }
                } else {
                    $this->command->warn("  No matching sources found for keyword: {$keywordData['phrase']}");
                }
            }
        }

        $this->command->info('Port Douala Keyword Seeder completed! Added 120+ strategic keywords from competitor_keyword_category.yml for comprehensive port monitoring.');
    }

    /**
     * Get GeographicFocus IDs from country codes (e.g. CM, CF, TD)
     */
    private function getGeographicFocusIds(array $countryCodes): array
    {
        return GeographicFocus::whereIn('code', $countryCodes)->pluck('id')->toArray();
    }

    /**
     * Get source preferences based on keyword context
     */
    private function getSourcePreferences($keywordData): array
    {
        $preferences = ['official_sources', 'news_outlets'];
        
        // Add specific preferences based on category
        if (strpos($keywordData['category'], 'port') !== false) {
            $preferences[] = 'port_authorities';
        }
        if (strpos($keywordData['category'], 'maritime') !== false) {
            $preferences[] = 'maritime_organizations';
        }
        if (strpos($keywordData['category'], 'economic') !== false) {
            $preferences[] = 'economic_institutions';
        }
        
        return $preferences;
    }

    /**
     * Get alert conditions based on priority
     */
    private function getAlertConditions($priority): array
    {
        $conditions = ['mentions_increase', 'new_developments'];
        
        if ($priority === 'critical') {
            $conditions[] = 'immediate_alerts';
            $conditions[] = 'urgent_keywords';
        } elseif ($priority === 'high') {
            $conditions[] = 'significant_changes';
        } elseif ($priority === 'normal') {
            $conditions[] = 'regular_monitoring';
        }
        
        return $conditions;
    }

    /**
     * Get relevant sources for each keyword based on intelligent content mapping
     */
    private function getRelevantSources($allSources, $keywordData): array
    {
        $relevantSources = [];
        $phrase = strtolower($keywordData['phrase']);
        $category = $keywordData['category'];
        $priority = $keywordData['priority'];

        // Priority-based source allocation
        $maxSources = match($priority) {
            'critical' => 8,
            'high' => 6,
            'normal' => 4,
            'low' => 2,
            default => 4
        };

        // Define source mapping based on keyword content and category
        $sourceMapping = $this->getSourceMappingByKeyword($phrase, $category);
        
        // Filter sources based on intelligent mapping
        $filtered = $allSources->filter(function ($source) use ($sourceMapping, $phrase, $category) {
            $sourceName = strtolower($source->name);
            $sourceUrl = strtolower($source->base_url ?? '');
            
            // Skip sources without URLs
            if (empty($sourceUrl)) {
                return false;
            }

            // Check against specific source mappings
            foreach ($sourceMapping as $mapping) {
                if ($this->matchesSourceCriteria($source, $mapping)) {
                    return true;
                }
            }

            return false;
        });

        // Get selection of relevant sources (prioritize exact matches)
        if ($filtered->count() > 0) {
            $selectedCount = min($maxSources, $filtered->count());
            $relevantSources = $filtered->take($selectedCount)->pluck('id')->toArray();
        }

        return $relevantSources;
    }

    /**
     * Get source mapping based on keyword content and category
     */
    private function getSourceMappingByKeyword(string $phrase, string $category): array
    {
        $mappings = [];

        // Port-specific keywords
        if (strpos($phrase, 'port') !== false || strpos($phrase, 'douala') !== false) {
            $mappings[] = ['type' => 'port_maritime', 'priority' => 'high'];
            $mappings[] = ['type' => 'cameroon_local', 'priority' => 'high'];
            $mappings[] = ['type' => 'africa_regional', 'priority' => 'medium'];
        }

        // Maritime and shipping keywords
        if (in_array($phrase, ['trafic', 'marchandises conteneurisées', 'lignes maritimes', 'porte-conteneurs', 'réparation navale', 'portiques', 'cargo', 'shipping', 'container', 'terminal', 'logistics', 'freight'])) {
            $mappings[] = ['type' => 'maritime_shipping', 'priority' => 'high'];
            $mappings[] = ['type' => 'port_maritime', 'priority' => 'high'];
            $mappings[] = ['type' => 'trade_commerce', 'priority' => 'medium'];
        }

        // Cameroon-specific keywords
        if (strpos($phrase, 'cameroon') !== false || strpos($phrase, 'douala') !== false || strpos($phrase, 'kribi') !== false) {
            $mappings[] = ['type' => 'cameroon_local', 'priority' => 'high'];
            $mappings[] = ['type' => 'africa_regional', 'priority' => 'medium'];
        }

        // CEMAC and regional keywords
        if (strpos($phrase, 'cemac') !== false || strpos($phrase, 'africa') !== false || strpos($phrase, 'regional') !== false) {
            $mappings[] = ['type' => 'africa_regional', 'priority' => 'high'];
            $mappings[] = ['type' => 'cameroon_local', 'priority' => 'medium'];
        }

        // Business and economic keywords
        if (in_array($phrase, ['investment', 'revenue', 'growth', 'development', 'business', 'economy', 'financement', 'accords d\'échanges commerciaux'])) {
            $mappings[] = ['type' => 'business_economic', 'priority' => 'high'];
            $mappings[] = ['type' => 'trade_commerce', 'priority' => 'medium'];
            $mappings[] = ['type' => 'africa_regional', 'priority' => 'medium'];
        }

        // Infrastructure and projects
        if (strpos($phrase, 'infrastructure') !== false || strpos($phrase, 'projet') !== false || strpos($phrase, 'modernisation') !== false) {
            $mappings[] = ['type' => 'infrastructure_projects', 'priority' => 'high'];
            $mappings[] = ['type' => 'business_economic', 'priority' => 'medium'];
            $mappings[] = ['type' => 'cameroon_local', 'priority' => 'medium'];
        }

        // Technology and innovation
        if (in_array($phrase, ['digitalisation', 'smart', 'innovation', 'technologique', 'blockchain', 'automatisation', 'e-port'])) {
            $mappings[] = ['type' => 'technology_innovation', 'priority' => 'high'];
            $mappings[] = ['type' => 'business_economic', 'priority' => 'medium'];
        }

        // Environment and security
        if (in_array($phrase, ['pollution', 'environnement', 'sécurité', 'safety', 'accidents', 'risques', 'crise'])) {
            $mappings[] = ['type' => 'environment_security', 'priority' => 'high'];
            $mappings[] = ['type' => 'cameroon_local', 'priority' => 'medium'];
        }

        // Government and institutions
        if (strpos($phrase, 'gouvernement') !== false || strpos($phrase, 'ministère') !== false || strpos($phrase, 'institution') !== false || strpos($phrase, 'directeur') !== false) {
            $mappings[] = ['type' => 'government_official', 'priority' => 'high'];
            $mappings[] = ['type' => 'cameroon_local', 'priority' => 'high'];
        }

        // Specific person names and key personnel
        if (in_array($phrase, ['cyrus ngo', 'cyrus', 'ngo'])) {
            $mappings[] = ['type' => 'cameroon_local', 'priority' => 'high'];
            $mappings[] = ['type' => 'port_maritime', 'priority' => 'high'];
            $mappings[] = ['type' => 'government_official', 'priority' => 'high'];
            $mappings[] = ['type' => 'business_economic', 'priority' => 'medium'];
        }

        // Specific port acronyms
        if (in_array($phrase, ['pak', 'port autonome de kribi'])) {
            $mappings[] = ['type' => 'port_maritime', 'priority' => 'high'];
            $mappings[] = ['type' => 'cameroon_local', 'priority' => 'high'];
            $mappings[] = ['type' => 'africa_regional', 'priority' => 'medium'];
            $mappings[] = ['type' => 'business_economic', 'priority' => 'medium'];
        }

        if (in_array($phrase, ['pal', 'port autonome de lomé'])) {
            $mappings[] = ['type' => 'port_maritime', 'priority' => 'high'];
            $mappings[] = ['type' => 'africa_regional', 'priority' => 'high'];
            $mappings[] = ['type' => 'maritime_shipping', 'priority' => 'medium'];
            $mappings[] = ['type' => 'business_economic', 'priority' => 'medium'];
        }

        return $mappings;
    }

    /**
     * Check if source matches the criteria
     */
    private function matchesSourceCriteria($source, array $mapping): bool
    {
        $sourceName = strtolower($source->name);
        $sourceUrl = strtolower($source->base_url ?? '');

        switch ($mapping['type']) {
            case 'port_maritime':
                return strpos($sourceName, 'port') !== false || 
                       strpos($sourceName, 'maritime') !== false ||
                       strpos($sourceUrl, 'port') !== false ||
                       strpos($sourceUrl, 'maritime') !== false;

            case 'maritime_shipping':
                return strpos($sourceName, 'shipping') !== false ||
                       strpos($sourceName, 'cargo') !== false ||
                       strpos($sourceName, 'logistics') !== false ||
                       strpos($sourceUrl, 'shipping') !== false ||
                       strpos($sourceUrl, 'cargo') !== false;

            case 'cameroon_local':
                return strpos($sourceName, 'cameroon') !== false ||
                       strpos($sourceName, 'douala') !== false ||
                       strpos($sourceUrl, 'cameroon') !== false ||
                       strpos($sourceUrl, '.cm') !== false;

            case 'africa_regional':
                return strpos($sourceName, 'africa') !== false ||
                       strpos($sourceName, 'african') !== false ||
                       strpos($sourceUrl, 'africa') !== false ||
                       strpos($sourceUrl, 'african') !== false;

            case 'business_economic':
                return strpos($sourceName, 'business') !== false ||
                       strpos($sourceName, 'economic') !== false ||
                       strpos($sourceName, 'finance') !== false ||
                       strpos($sourceUrl, 'business') !== false ||
                       strpos($sourceUrl, 'economic') !== false;

            case 'trade_commerce':
                return strpos($sourceName, 'trade') !== false ||
                       strpos($sourceName, 'commerce') !== false ||
                       strpos($sourceName, 'shipping') !== false ||
                       strpos($sourceUrl, 'trade') !== false;

            case 'infrastructure_projects':
                return strpos($sourceName, 'infrastructure') !== false ||
                       strpos($sourceName, 'project') !== false ||
                       strpos($sourceName, 'development') !== false;

            case 'technology_innovation':
                return strpos($sourceName, 'tech') !== false ||
                       strpos($sourceName, 'innovation') !== false ||
                       strpos($sourceName, 'digital') !== false;

            case 'environment_security':
                return strpos($sourceName, 'environment') !== false ||
                       strpos($sourceName, 'security') !== false ||
                       strpos($sourceName, 'safety') !== false;

            case 'government_official':
                return strpos($sourceName, 'government') !== false ||
                       strpos($sourceName, 'official') !== false ||
                       strpos($sourceName, 'ministry') !== false ||
                       strpos($sourceUrl, 'gov') !== false;

            default:
                return false;
        }
    }
}
