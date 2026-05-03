<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Service;

class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $services = [
            [
                'name' => 'StratagemAI Corporate',
                'description' => 'Main corporate intelligence service for internal teams',
                'code' => 'CORP',
                'is_active' => true,
            ],
            [
                'name' => 'StratagemAI Enterprise',
                'description' => 'Enterprise-level competitive intelligence service',
                'code' => 'ENT',
                'is_active' => true,
            ],
            [
                'name' => 'StratagemAI Professional',
                'description' => 'Professional service for mid-market clients',
                'code' => 'PRO',
                'is_active' => true,
            ],
            [
                'name' => 'StratagemAI Research',
                'description' => 'Research and development intelligence service',
                'code' => 'RES',
                'is_active' => true,
            ],
            [
                'name' => 'StratagemAI Healthcare',
                'description' => 'Specialized healthcare intelligence service',
                'code' => 'HEALTH',
                'is_active' => true,
            ],
            [
                'name' => 'StratagemAI Financial',
                'description' => 'Financial services intelligence platform',
                'code' => 'FIN',
                'is_active' => true,
            ],
            [
                'name' => 'StratagemAI Tech',
                'description' => 'Technology sector intelligence service',
                'code' => 'TECH',
                'is_active' => true,
            ],
            [
                'name' => 'StratagemAI Government',
                'description' => 'Government and public sector intelligence',
                'code' => 'GOV',
                'is_active' => true,
            ],
        ];

        foreach ($services as $service) {
            Service::firstOrCreate(
                ['code' => $service['code']],
                $service
            );
        }

        $this->command->info('Services created successfully!');
    }
}
