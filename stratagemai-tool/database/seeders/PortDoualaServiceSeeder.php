<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Service;

class PortDoualaServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * Creates services specifically aligned with Port Autonome de Douala operations
     * and strategic maritime logistics monitoring.
     */
    public function run(): void
    {
        $portDoualaServices = [
            [
                'name' => 'Marine Operations Department',
                'description' => 'Vessel traffic management, pilotage services, towage operations, berth allocation, and marine safety coordination for Port Autonome de Douala',
                'code' => 'MAR-OPS',
                'is_active' => true,
            ],
            [
                'name' => 'Cargo Operations Department',
                'description' => 'Container handling, bulk cargo operations, general cargo management, warehouse operations, and cargo tracking systems',
                'code' => 'CARGO',
                'is_active' => true,
            ],
            [
                'name' => 'Commercial Department',
                'description' => 'Tariff management, customer relations, commercial negotiations, port dues collection, and revenue optimization',
                'code' => 'COMM',
                'is_active' => true,
            ],
            [
                'name' => 'Engineering & Infrastructure',
                'description' => 'Port infrastructure maintenance, quay wall management, equipment maintenance, dredging operations, and technical project oversight',
                'code' => 'ENG',
                'is_active' => true,
            ],
            [
                'name' => 'Customs & Security Department',
                'description' => 'Customs clearance coordination, port security operations, ISPS code compliance, access control, and cargo inspection facilitation',
                'code' => 'CUST-SEC',
                'is_active' => true,
            ],
            [
                'name' => 'Planning & Statistics Department',
                'description' => 'Port performance analytics, traffic forecasting, capacity planning, statistical reporting, and strategic development planning',
                'code' => 'PLAN',
                'is_active' => true,
            ],
            [
                'name' => 'Finance & Administration',
                'description' => 'Financial management, budget planning, accounting operations, human resources, and administrative services coordination',
                'code' => 'FIN-ADMIN',
                'is_active' => true,
            ],
            [
                'name' => 'Information Technology Department',
                'description' => 'Port management systems, ICT infrastructure, digital transformation initiatives, and technology integration projects',
                'code' => 'IT',
                'is_active' => true,
            ],
            [
                'name' => 'Health, Safety & Environment',
                'description' => 'Occupational safety management, environmental compliance, emergency response coordination, and health & safety training programs',
                'code' => 'HSE',
                'is_active' => true,
            ],
            [
                'name' => 'Legal & Regulatory Affairs',
                'description' => 'Legal compliance, contract management, regulatory affairs, dispute resolution, and policy development coordination',
                'code' => 'LEGAL',
                'is_active' => true,
            ],
        ];

        foreach ($portDoualaServices as $service) {
            Service::firstOrCreate(
                ['code' => $service['code']],
                $service
            );
        }

        $this->command->info('Port Autonome de Douala departmental services created successfully!');
        $this->command->info('Created ' . count($portDoualaServices) . ' departmental services matching actual port authority structure.');
    }
}
