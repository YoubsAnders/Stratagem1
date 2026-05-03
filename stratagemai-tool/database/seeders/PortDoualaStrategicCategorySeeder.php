<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use App\Models\Service;
use Illuminate\Support\Str;

class PortDoualaStrategicCategorySeeder extends Seeder
{
    /**
     * Strategic Categories for Port Autonome de Douala Monitoring
     */
    public function run(): void
    {
        $services = Service::all();
        
        if ($services->isEmpty()) {
            $this->command->warn('Services must be seeded first!');
            return;
        }
        
        $strategicCategories = [
            // Categories from competitor_keyword_category.yml
            [
                'name' => 'Concurrents & écosystème régional',
                'description' => 'Concurrents directs et écosystème régional du Port de Douala',
                'color' => '#3B82F6',
                'is_active' => true,
            ],
            [
                'name' => 'Institutions & Port Autonome',
                'description' => 'Institutions et administration du Port Autonome de Douala',
                'color' => '#8B5CF6',
                'is_active' => true,
            ],
            [
                'name' => 'Conventions, accords & partenariats',
                'description' => 'Conventions, accords et partenariats du Port de Douala',
                'color' => '#EF4444',
                'is_active' => true,
            ],
            [
                'name' => 'Activités portuaires',
                'description' => 'Activités et opérations portuaires du Port de Douala',
                'color' => '#10B981',
                'is_active' => true,
            ],
            [
                'name' => 'Statistiques & rapports',
                'description' => 'Statistiques et rapports de performance du Port de Douala',
                'color' => '#F59E0B',
                'is_active' => true,
            ],
            [
                'name' => 'Concurrence & benchmarking',
                'description' => 'Analyse concurrentielle et benchmarking des ports régionaux',
                'color' => '#EC4899',
                'is_active' => true,
            ],
            [
                'name' => 'Pays enclavés utilisateurs du Port',
                'description' => 'Pays enclavés utilisant le Port de Douala comme accès maritime',
                'color' => '#06B6D4',
                'is_active' => true,
            ],
            [
                'name' => 'Finances & développement',
                'description' => 'Financement et développement du Port de Douala',
                'color' => '#84CC16',
                'is_active' => true,
            ],
            [
                'name' => 'Sécurité & réglementation',
                'description' => 'Sécurité et réglementation portuaire',
                'color' => '#22C55E',
                'is_active' => true,
            ],
            [
                'name' => 'Ports concurrents & régionaux',
                'description' => 'Ports concurrents et régionaux',
                'color' => '#6366F1',
                'is_active' => true,
            ],
            [
                'name' => 'Femmes & secteur maritime',
                'description' => 'Promotion des femmes dans le secteur maritime',
                'color' => '#F97316',
                'is_active' => true,
            ],
            [
                'name' => 'Contexte social & politique autour du Port',
                'description' => 'Contexte social et politique autour du Port de Douala',
                'color' => '#A855F7',
                'is_active' => true,
            ],
            [
                'name' => 'Relations internationales & diplomatie',
                'description' => 'Relations internationales et diplomatie portuaire',
                'color' => '#FBBF24',
                'is_active' => true,
            ],
            [
                'name' => 'Économie & compétitivité',
                'description' => 'Économie et compétitivité du Port de Douala',
                'color' => '#14B8A6',
                'is_active' => true,
            ],
            [
                'name' => 'Infrastructures & projets',
                'description' => 'Infrastructures et projets du Port de Douala',
                'color' => '#8B5CF6',
                'is_active' => true,
            ],
            [
                'name' => 'Environnement & sécurité',
                'description' => 'Environnement et sécurité maritime',
                'color' => '#374151',
                'is_active' => true,
            ],
            [
                'name' => 'Innovation & digitalisation',
                'description' => 'Innovation et digitalisation portuaire',
                'color' => '#DC2626',
                'is_active' => true,
            ],
        ];

        foreach ($strategicCategories as $categoryData) {
            $categoryData['slug'] = Str::slug($categoryData['name']);
            $categoryData['service_id'] = $services->random()->id;
            
            Category::firstOrCreate(
                ['name' => $categoryData['name']],
                $categoryData
            );
        }

        $this->command->info('Port Douala Strategic Category Seeder completed! Added 17 specialized categories from competitor_keyword_category.yml for comprehensive port monitoring.');
    }
}
