<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class GeographicFocusSeeder extends Seeder
{
    public function run(): void
    {
        $filePath = database_path('seeders/data/countries.csv');

        if (!File::exists($filePath)) {
            $this->command->error("countries.csv not found at {$filePath}");
            return;
        }

        $lines = File::lines($filePath);
        $header = true;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') continue;
            if ($header) {
                $header = false;
                continue;
            } // skip header row

            [$code, $name, $description, $lat, $lng, $type] = str_getcsv($line);

            DB::table('geographic_focuses')->updateOrInsert(
                ['code' => $code],
                [
                    'id' => Str::uuid(),
                    'name' => $name,
                    'description' => $description,
                    'latitude' => $lat ?: null,
                    'longitude' => $lng ?: null,
                    'type' =>  $type ?: 'country',
                    'is_active' => true,
                    'sort_order' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // Enforce les trois pays cibles pour la configuration multi-pays
        $priorityCountries = [
            ['code' => 'CM', 'name' => 'Cameroon', 'description' => 'Republic of Cameroon', 'latitude' => 7.369722, 'longitude' => 12.354722, 'type' => 'country'],
            ['code' => 'CF', 'name' => 'Central African Republic', 'description' => 'Central African Republic', 'latitude' => 6.611111, 'longitude' => 20.939444, 'type' => 'country'],
            ['code' => 'TD', 'name' => 'Chad', 'description' => 'Republic of Chad', 'latitude' => 15.454166, 'longitude' => 18.732207, 'type' => 'country'],
        ];

        foreach ($priorityCountries as $country) {
            DB::table('geographic_focuses')->updateOrInsert(
                ['code' => $country['code']],
                [
                    'id' => DB::table('geographic_focuses')->where('code', $country['code'])->value('id') ?? Str::uuid(),
                    'name' => $country['name'],
                    'description' => $country['description'],
                    'latitude' => $country['latitude'],
                    'longitude' => $country['longitude'],
                    'type' => $country['type'],
                    'is_active' => true,
                    'sort_order' => 0,
                    'updated_at' => now(),
                ]
            );
        }

        $this->command->info("Countries imported successfully.");
    }
}
