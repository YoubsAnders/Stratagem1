<?php

namespace Database\Seeders;

use App\Models\SourcePreference;
use App\Models\SourceCategory;
use App\Models\Service;
use Illuminate\Database\Seeder;

class SourcePreferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $services = Service::all();
        
        if ($services->isEmpty()) {
            $this->command->warn('Services must be seeded first!');
            return;
        }
      

        // Now create source preferences
        $sourcePreferences = [
            [
                'source_name' => 'News Sites',
                'source_url' => 'https://example-news.com',
                'source_category_id' => SourceCategory::where('name', 'Traditional Media')->first()->id,
                'source_description' => 'Traditional news websites and online newspapers'
            ],
            [
                'source_name' => 'Blogs',
                'source_url' => 'https://example-blogs.com',
                'source_category_id' => SourceCategory::where('name', 'Traditional Media')->first()->id,
                'source_description' => 'Independent blogs and personal websites'
            ],
            [
                'source_name' => 'Forums',
                'source_url' => 'https://example-forums.com',
                'source_category_id' => SourceCategory::where('name', 'Traditional Media')->first()->id,
                'source_description' => 'Discussion forums and community boards'
            ],
            [
                'source_name' => 'Social Media',
                'source_url' => 'https://example-social.com',
                'source_category_id' => SourceCategory::where('name', 'Social Media')->first()->id,
                'source_description' => 'General social media platforms'
            ],
            [
                'source_name' => 'Academic Papers',
                'source_url' => 'https://example-academic.com',
                'source_category_id' => SourceCategory::where('name', 'Academic Sources')->first()->id,
                'source_description' => 'Peer-reviewed journals and research papers'
            ],
            [
                'source_name' => 'Government Sites',
                'source_url' => 'https://example-government.com',
                'source_category_id' => SourceCategory::where('name', 'Official Sources')->first()->id,
                'source_description' => 'Official government websites and portals'
            ],
            [
                'source_name' => 'Corporate Sites',
                'source_url' => 'https://example-corporate.com',
                'source_category_id' => SourceCategory::where('name', 'Official Sources')->first()->id,
                'source_description' => 'Company websites and corporate information'
            ],
            [
                'source_name' => 'E-commerce',
                'source_url' => 'https://example-ecommerce.com',
                'source_category_id' => SourceCategory::where('name', 'Commercial Sites')->first()->id,
                'source_description' => 'Online stores and shopping platforms'
            ],
            [
                'source_name' => 'Wikipedia',
                'source_url' => 'https://wikipedia.org',
                'source_category_id' => SourceCategory::where('name', 'Information Hubs')->first()->id,
                'source_description' => 'Collaborative online encyclopedia'
            ],
            [
                'source_name' => 'Reddit',
                'source_url' => 'https://reddit.com',
                'source_category_id' => SourceCategory::where('name', 'Social Media')->first()->id,
                'source_description' => 'Social news aggregation and discussion website'
            ],
            [
                'source_name' => 'Twitter',
                'source_url' => 'https://twitter.com',
                'source_category_id' => SourceCategory::where('name', 'Social Media')->first()->id,
                'source_description' => 'Microblogging and social networking service'
            ],
            [
                'source_name' => 'YouTube',
                'source_url' => 'https://youtube.com',
                'source_category_id' => SourceCategory::where('name', 'Social Media')->first()->id,
                'source_description' => 'Video sharing platform'
            ],
        ];

        foreach ($sourcePreferences as $index => $preference) {
            // Assign source preferences to different services in a round-robin fashion
            $service = $services->skip($index % $services->count())->first();
            
            SourcePreference::updateOrCreate(
                ['source_name' => $preference['source_name']],
                array_merge($preference, [
                    'is_active' => true,
                    'service_id' => $service->id,
                ])
            );
        }
        
        $this->command->info('Source preferences created successfully!');
    }
}
