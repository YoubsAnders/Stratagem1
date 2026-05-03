<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\SourceExclusion;
use App\Models\Service;

class SourceExclusionSeeder extends Seeder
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
        
        $sourceExclusions = [
            ['code' => 'spam', 'name' => 'Spam Sites', 'severity' => 'medium'],
            ['code' => 'adult', 'name' => 'Adult Content', 'severity' => 'high'],
            ['code' => 'gambling', 'name' => 'Gambling', 'severity' => 'high'],
            ['code' => 'violence', 'name' => 'Violence/Gore', 'severity' => 'critical'],
            ['code' => 'hate', 'name' => 'Hate Speech', 'severity' => 'critical'],
            ['code' => 'piracy', 'name' => 'Piracy', 'severity' => 'high'],
            ['code' => 'malware', 'name' => 'Malware/Phishing', 'severity' => 'critical'],
            ['code' => 'fake-news', 'name' => 'Fake News', 'severity' => 'medium'],
            ['code' => 'clickbait', 'name' => 'Clickbait', 'severity' => 'medium'],
            ['code' => 'ads', 'name' => 'Advertisement Pages', 'severity' => 'low'],
        ];

        foreach ($sourceExclusions as $index => $exclusion) {
            // Assign source exclusions to different services in a round-robin fashion
            $service = $services->skip($index % $services->count())->first();
            
            SourceExclusion::updateOrCreate(
                ['code' => $exclusion['code']],
                array_merge($exclusion, [
                    'is_active' => true,
                    'service_id' => $service->id,
                    'type' => 'domain', // Default type
                    'pattern' => $exclusion['name'], // Use name as pattern
                    'reason' => 'Automatic seeding - ' . $exclusion['name'],
                ])
            );
        }
        
        $this->command->info('Source exclusions created successfully!');
    }
}
