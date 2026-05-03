<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $services = Service::all();
        $users = User::all();
        
        if ($services->isEmpty()) {
            $this->command->warn('Services must be seeded first!');
            return;
        }
        
        $categories = [
            [
                'name' => 'Technology',
                'description' => 'Technology trends, innovations, and industry developments',
                'color' => '#3B82F6',
                'is_active' => true,
            ],
            [
                'name' => 'Artificial Intelligence',
                'description' => 'AI developments, machine learning, and automation',
                'color' => '#8B5CF6',
                'is_active' => true,
            ],
            [
                'name' => 'Cybersecurity',
                'description' => 'Security threats, data protection, and cyber defense',
                'color' => '#EF4444',
                'is_active' => true,
            ],
            [
                'name' => 'Healthcare',
                'description' => 'Medical technology, pharmaceutical, and healthcare services',
                'color' => '#10B981',
                'is_active' => true,
            ],
            [
                'name' => 'Finance & Banking',
                'description' => 'Financial services, banking, and fintech developments',
                'color' => '#F59E0B',
                'is_active' => true,
            ],
            [
                'name' => 'E-commerce',
                'description' => 'Online retail, digital marketplaces, and e-commerce platforms',
                'color' => '#EC4899',
                'is_active' => true,
            ],
            [
                'name' => 'Cloud Computing',
                'description' => 'Cloud services, infrastructure, and platform developments',
                'color' => '#06B6D4',
                'is_active' => true,
            ],
            [
                'name' => 'Automotive',
                'description' => 'Vehicle technology, electric vehicles, and transportation',
                'color' => '#84CC16',
                'is_active' => true,
            ],
            [
                'name' => 'Energy & Sustainability',
                'description' => 'Renewable energy, sustainability initiatives, and green technology',
                'color' => '#22C55E',
                'is_active' => true,
            ],
            [
                'name' => 'Telecommunications',
                'description' => 'Network infrastructure, 5G, and communication technologies',
                'color' => '#6366F1',
                'is_active' => true,
            ],
            [
                'name' => 'Social Media',
                'description' => 'Social platforms, digital marketing, and online communities',
                'color' => '#F97316',
                'is_active' => true,
            ],
            [
                'name' => 'Gaming & Entertainment',
                'description' => 'Video games, streaming services, and entertainment technology',
                'color' => '#A855F7',
                'is_active' => true,
            ],
            [
                'name' => 'Blockchain & Cryptocurrency',
                'description' => 'Blockchain technology, digital currencies, and DeFi',
                'color' => '#FBBF24',
                'is_active' => true,
            ],
            [
                'name' => 'Startups & Venture Capital',
                'description' => 'Startup ecosystem, funding rounds, and venture capital',
                'color' => '#EF4444',
                'is_active' => true,
            ],
            [
                'name' => 'Retail & Consumer Goods',
                'description' => 'Retail industry, consumer products, and market trends',
                'color' => '#14B8A6',
                'is_active' => true,
            ],
            [
                'name' => 'Real Estate',
                'description' => 'Property markets, real estate technology, and urban development',
                'color' => '#8B5CF6',
                'is_active' => true,
            ],
            [
                'name' => 'Legal & Compliance',
                'description' => 'Legal technology, regulatory changes, and compliance',
                'color' => '#374151',
                'is_active' => true,
            ],
            [
                'name' => 'Manufacturing',
                'description' => 'Industrial technology, automation, and manufacturing processes',
                'color' => '#DC2626',
                'is_active' => true,
            ],
            [
                'name' => 'Education & Training',
                'description' => 'EdTech, online learning, and educational services',
                'color' => '#7C3AED',
                'is_active' => true,
            ],
            [
                'name' => 'Government & Public Sector',
                'description' => 'Government technology, public services, and policy changes',
                'color' => '#1D4ED8',
                'is_active' => true,
            ],
        ];

        foreach ($categories as $index => $category) {
            // Assign categories to different services in a round-robin fashion
            $service = $services->skip($index % $services->count())->first();
            $user = $users->where('service_id', $service->id)->first() ?? $users->first();
            
            Category::firstOrCreate(
                ['slug' => Str::slug($category['name'])],
                array_merge($category, [
                    'slug' => Str::slug($category['name']),
                    'service_id' => $service->id,
                    'created_by' => $user->id,
                ])
            );
        }

        $this->command->info('Categories created successfully!');
    }
}
