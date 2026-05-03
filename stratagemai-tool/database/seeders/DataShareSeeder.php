<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\DataShare;
use App\Models\User;
use App\Models\CapturedInformation;

class DataShareSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();
        $capturedInformation = CapturedInformation::all();

        if ($users->isEmpty() || $capturedInformation->isEmpty()) {
            $this->command->warn('Users and Captured Information must be seeded first!');
            return;
        }

        $shareTypes = ['internal', 'external', 'public'];
        $shareReasons = [
            'Strategic analysis',
            'Competitive intelligence',
            'Market research',
            'Risk assessment',
            'Opportunity identification',
            'Trend monitoring',
            'Executive briefing',
            'Team collaboration',
            'Client presentation',
            'Stakeholder update',
        ];

        $recipientTypes = [
            'department',
            'team',
            'individual',
            'external_partner',
            'client',
            'executive',
        ];

        // Create sample data shares
        for ($i = 0; $i < 25; $i++) {
            $sharedBy = $users->random();
            $capturedInfo = $capturedInformation->random();

            DataShare::create([
                'user_id' => $sharedBy->id,
                'captured_information_id' => $capturedInfo->id,
                'channel' => collect(['email', 'sms', 'whatsapp'])->random(),
                'recipient' => 'user' . rand(1, 100) . '@example.com',
                'custom_message' => $shareReasons[array_rand($shareReasons)],
                'share_data' => json_encode([
                    'include_summary' => true,
                    'include_source' => true,
                    'include_sentiment' => (bool) rand(0, 1),
                    'include_entities' => (bool) rand(0, 1),
                ]),
                'delivery_confirmed' => (bool) rand(0, 1),
                'delivered_at' => rand(0, 1) ? now()->subHours(rand(1, 168)) : null,
                'delivery_error' => rand(0, 10) === 0 ? 'Failed to deliver message' : null,
                'created_at' => now()->subDays(rand(1, 30)),
            ]);
        }

        $this->command->info('Data shares created successfully!');
    }
}
