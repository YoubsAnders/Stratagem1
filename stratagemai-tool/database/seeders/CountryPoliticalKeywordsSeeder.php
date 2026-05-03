<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Keyword;
use App\Models\Category;
use App\Models\User;
use App\Models\GeographicFocus;
use App\Models\Language;
use Carbon\Carbon;

class CountryPoliticalKeywordsSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::first();
        if (!$user) {
            $this->command->warn('Aucun utilisateur trouvé. Veuillez dabord executer UserSeeder.');
            return;
        }

        $category = Category::firstOrCreate(
            ['slug' => 'government-public-sector'],
            [
                'name' => 'Government & Public Sector',
                'description' => 'Politique, gouvernance et institutions publiques',
                'is_active' => true,
                'service_id' => $user->service_id,
                'created_by' => $user->id,
            ]
        );

        $tdFocus = GeographicFocus::where('code', 'TD')->first();
        $cfFocus = GeographicFocus::where('code', 'CF')->first();

        if (!$tdFocus || !$cfFocus) {
            $this->command->warn('Focus geographique TD ou CF manquant. Veuillez executer GeographicFocusSeeder.');
            return;
        }

        $french = Language::where('code', 'fr')->first();
        $languageId = $french ? $french->id : null;

        $keywords = [
            ['phrase' => 'gouvernement tchadien', 'focus' => [$tdFocus->id]],
            ['phrase' => 'transition politique Tchad', 'focus' => [$tdFocus->id]],
            ['phrase' => 'negociations civilo-militaires Tchad', 'focus' => [$tdFocus->id]],
            ['phrase' => 'reforme electorale Tchad', 'focus' => [$tdFocus->id]],
            ['phrase' => 'fonds developpement Tchad', 'focus' => [$tdFocus->id]],

            ['phrase' => 'gouvernement centrafricain', 'focus' => [$cfFocus->id]],
            ['phrase' => 'transition politique Centrafrique', 'focus' => [$cfFocus->id]],
            ['phrase' => 'accords de paix RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'gouvernance publique Centrafrique', 'focus' => [$cfFocus->id]],
            ['phrase' => 'developpement economique RCA', 'focus' => [$cfFocus->id]],

            ['phrase' => 'politique regionale Tchad Centrafrique', 'focus' => [$tdFocus->id, $cfFocus->id]],
            ['phrase' => 'coope9ration regionale Tchad RCA', 'focus' => [$tdFocus->id, $cfFocus->id]],
            ['phrase' => 'se9curite frontaliere', 'focus' => [$tdFocus->id, $cfFocus->id]],
            ['phrase' => 'aide humanitaire sud Sahara', 'focus' => [$tdFocus->id, $cfFocus->id]],

            // PRÉSIDENCE & GOUVERNANCE
            ['phrase' => 'Présidence RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'Chef de l’État RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'Faustin-Archange Touadéra', 'focus' => [$cfFocus->id]],
            ['phrase' => 'Palais présidentiel Bangui', 'focus' => [$cfFocus->id]],
            ['phrase' => 'Conseiller spécial présidence', 'focus' => [$cfFocus->id]],
            ['phrase' => 'Décret présidentiel RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'Discours présidentiel RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'Réforme institutionnelle RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'Constitution RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'Gouvernance RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'Politique publique RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'Décision présidentielle', 'focus' => [$cfFocus->id]],
            ['phrase' => 'remaniement gouvernemental RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'nomination stratégique RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'crise politique RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'opposition politique RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'stabilité institutionnelle', 'focus' => [$cfFocus->id]],
            ['phrase' => 'influence présidentielle', 'focus' => [$cfFocus->id]],
            ['phrase' => 'stratégie nationale RCA', 'focus' => [$cfFocus->id]],

            // SÉCURITÉ & DÉFENSE
            ['phrase' => 'sécurité nationale RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'forces armées centrafricaines (FACA)', 'focus' => [$cfFocus->id]],
            ['phrase' => 'groupe Wagner RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'instructeurs russes RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'coopération militaire Russie RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'mercenaires RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'sécurité intérieure RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'lutte contre groupes armés RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'milices RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'conflit armé RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'stabilisation RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'offensive militaire RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'reconquête territoire RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'zones sous contrôle RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'attaque armée Bangui', 'focus' => [$cfFocus->id]],
            ['phrase' => 'présence russe en Afrique centrale', 'focus' => [$cfFocus->id]],
            ['phrase' => 'influence Russie RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'stratégie sécuritaire Russie Afrique', 'focus' => [$cfFocus->id]],
            ['phrase' => 'retrait forces internationales RCA', 'focus' => [$cfFocus->id]],

            // COOPÉRATION RCA – RUSSIE
            ['phrase' => 'coopération bilatérale RCA Russie', 'focus' => [$cfFocus->id]],
            ['phrase' => 'partenariat stratégique Russie RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'accords Russie RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'aide militaire Russie RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'coopération économique Russie RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'formation militaire Russie RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'livraison armes RCA Russie', 'focus' => [$cfFocus->id]],
            ['phrase' => 'exploitation minière Russie RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'or RCA Russie', 'focus' => [$cfFocus->id]],
            ['phrase' => 'diamant RCA Russie', 'focus' => [$cfFocus->id]],
            ['phrase' => 'ressources naturelles RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'relations diplomatiques Russie RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'sommet Russie Afrique', 'focus' => [$cfFocus->id]],
            ['phrase' => 'soutien Russie gouvernement RCA', 'focus' => [$cfFocus->id]],

            // SANTÉ & ACTIONS PUBLIQUES
            ['phrase' => 'système de santé RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'politique sanitaire RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'ministère santé RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'accès aux soins RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'crise sanitaire RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'épidémie RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'urgence sanitaire RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'vaccination RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'ONG santé RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'aide humanitaire santé RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'programme santé présidentiel RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'réforme hospitalière RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'investissement santé RCA', 'focus' => [$cfFocus->id]],

            // CONTEXTE GLOBAL & INFLUENCE
            ['phrase' => 'image internationale RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'perception gouvernement RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'communication présidentielle', 'focus' => [$cfFocus->id]],
            ['phrase' => 'propagande politique RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'désinformation RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'ONU RCA (MINUSCA)', 'focus' => [$cfFocus->id]],
            ['phrase' => 'Union africaine RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'France RCA relations', 'focus' => [$cfFocus->id]],
            ['phrase' => 'Chine RCA coopération', 'focus' => [$cfFocus->id]],

            // MOTS-CLÉS TRANSVERSAUX
            ['phrase' => 'tension politique', 'focus' => [$cfFocus->id]],
            ['phrase' => 'instabilité', 'focus' => [$cfFocus->id]],
            ['phrase' => 'influence étrangère', 'focus' => [$cfFocus->id]],
            ['phrase' => 'crise sécuritaire', 'focus' => [$cfFocus->id]],
            ['phrase' => 'corruption RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'gouvernance fragile', 'focus' => [$cfFocus->id]],
            ['phrase' => 'investissement stratégique', 'focus' => [$cfFocus->id]],
            ['phrase' => 'partenariat international', 'focus' => [$cfFocus->id]],
            ['phrase' => 'souveraineté nationale', 'focus' => [$cfFocus->id]],
            ['phrase' => 'réforme stratégique', 'focus' => [$cfFocus->id]],
            ['phrase' => 'sécurité régionale', 'focus' => [$cfFocus->id]],

            // COMBINAISONS INTELLIGENTES
            ['phrase' => 'Touadéra Russie', 'focus' => [$cfFocus->id]],
            ['phrase' => 'RCA sécurité Russie', 'focus' => [$cfFocus->id]],
            ['phrase' => 'présidence RCA réforme', 'focus' => [$cfFocus->id]],
            ['phrase' => 'FACA opération', 'focus' => [$cfFocus->id]],
            ['phrase' => 'RCA santé crise', 'focus' => [$cfFocus->id]],
            ['phrase' => 'coopération Russie RCA accord', 'focus' => [$cfFocus->id]],

            // BONUS – MOTS CLÉS À HAUTE VALEUR STRATÉGIQUE
            ['phrase' => 'accord secret', 'focus' => [$cfFocus->id]],
            ['phrase' => 'négociation Russie RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'renforcement militaire', 'focus' => [$cfFocus->id]],
            ['phrase' => 'retrait forces internationales', 'focus' => [$cfFocus->id]],
            ['phrase' => 'crise gouvernementale RCA', 'focus' => [$cfFocus->id]],
            ['phrase' => 'changement constitutionnel', 'focus' => [$cfFocus->id]],
            ['phrase' => 'nouveau partenariat stratégique', 'focus' => [$cfFocus->id]],
        ];

        foreach ($keywords as $item) {
            Keyword::updateOrCreate(
                ['phrase' => $item['phrase']],
                [
                    'category_id' => $category->id,
                    'fetch_frequency' => 'daily',
                    'custom_frequency_hours' => null,
                    'data_retention_months' => 12,
                    'geographic_focus' => $item['focus'],
                    'languages' => $languageId ? [$languageId] : [],
                    'source_preferences' => [],
                    'source_exclusions' => [],
                    'is_active' => true,
                    'created_by' => $user->id,
                    'service_id' => $user->service_id,
                    'last_crawled_at' => Carbon::now(),
                    'next_crawl_at' => Carbon::now()->addHours(24),
                ]
            );
        }

        $this->command->info('Mots-cles politiques pour TD et CF inseres avec succes.');
    }
}
