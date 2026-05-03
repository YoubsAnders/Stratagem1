<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CountryConfiguration;

class CountryConfigurationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $countries = [
            [
                'country_code' => 'CM',
                'country_name' => 'Cameroun',
                'is_active' => true, // Par défaut Cameroun actif
                'settings' => [
                    'flag' => '🇨🇲',
                    'currency' => 'XAF',
                    'language' => 'fr',
                    'timezone' => 'Africa/Douala',
                    'capital' => 'Yaoundé',
                    'main_port' => 'Douala',
                    'region' => 'Afrique Centrale',
                ],
            ],
            [
                'country_code' => 'CF',
                'country_name' => 'République Centrafricaine',
                'is_active' => false,
                'settings' => [
                    'flag' => '🇨🇫',
                    'currency' => 'XAF',
                    'language' => 'fr',
                    'timezone' => 'Africa/Bangui',
                    'capital' => 'Bangui',
                    'main_port' => 'Bangui (via Douala)',
                    'region' => 'Afrique Centrale',
                ],
            ],
            [
                'country_code' => 'TD',
                'country_name' => 'Tchad',
                'is_active' => false,
                'settings' => [
                    'flag' => '🇹🇩',
                    'currency' => 'XAF',
                    'language' => 'fr',
                    'timezone' => 'Africa/Ndjamena',
                    'capital' => 'N\'Djamena',
                    'main_port' => 'N\'Djamena (via Douala)',
                    'region' => 'Afrique Centrale',
                ],
            ],
        ];

        foreach ($countries as $country) {
            CountryConfiguration::updateOrCreate(
                ['country_code' => $country['country_code']],
                $country
            );
        }

        $this->command->info('Country configurations seeded successfully.');
    }
}