<?php

namespace Database\Seeders;

use App\Models\SourceCategory;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class SourceCategorySeeder extends Seeder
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
        
        // First ensure categories exist
        $categories = [
            'traditional' => 'Traditional Media',
            'social' => 'Social Media',
            'academic' => 'Academic Sources',
            'official' => 'Official Sources',
            'commercial' => 'Commercial Sites',
            'information' => 'Information Hubs'
        ];

        $index = 0;
        foreach ($categories as $code => $name) {
            SourceCategory::updateOrCreate(
                ['name' => $name],
                [
                    'name' => $name,
                    'service_id' => $services[$index % $services->count()]->id
                ]
            );
            $index++;
        }
    }
}
