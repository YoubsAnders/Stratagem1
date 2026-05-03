<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Clean up any existing data that might be in wrong format FIRST
        $competitors = DB::table('competitors')->get();
        
        foreach ($competitors as $competitor) {
            $needsUpdate = false;
            $updates = [];
            
            // Fix key_products_services if it's not proper JSON array
            if (!empty($competitor->key_products_services)) {
                $cleanValue = $this->cleanJsonField($competitor->key_products_services);
                if ($cleanValue !== $competitor->key_products_services) {
                    $updates['key_products_services'] = $cleanValue;
                    $needsUpdate = true;
                }
            }
            
            // Fix key_personnel if it's not proper JSON array
            if (!empty($competitor->key_personnel)) {
                $cleanValue = $this->cleanJsonField($competitor->key_personnel);
                if ($cleanValue !== $competitor->key_personnel) {
                    $updates['key_personnel'] = $cleanValue;
                    $needsUpdate = true;
                }
            }
            
            if ($needsUpdate) {
                DB::table('competitors')
                    ->where('id', $competitor->id)
                    ->update($updates);
            }
        }

        // NOW add the PostgreSQL-compatible JSON validation constraints
        DB::statement("
            ALTER TABLE competitors 
            ADD CONSTRAINT check_key_products_services_format 
            CHECK (
                key_products_services IS NULL 
                OR jsonb_typeof(key_products_services::jsonb) = 'array'
            )
        ");

        DB::statement("
            ALTER TABLE competitors 
            ADD CONSTRAINT check_key_personnel_format 
            CHECK (
                key_personnel IS NULL 
                OR jsonb_typeof(key_personnel::jsonb) = 'array'
            )
        ");
    }

    /**
     * Clean a JSON field that may be double-encoded
     */
    private function cleanJsonField($value)
    {
        if (empty($value) || $value === 'null') {
            return json_encode([]);
        }

        // Handle double-encoded JSON strings like '"[\\"item1\\",\\"item2\\"]"'
        if (is_string($value) && str_starts_with($value, '"') && str_ends_with($value, '"')) {
            // Remove outer quotes and decode
            $unquoted = substr($value, 1, -1);
            // Unescape the inner JSON
            $unescaped = str_replace('\\"', '"', $unquoted);
            
            try {
                $decoded = json_decode($unescaped, true);
                if (is_array($decoded)) {
                    // Filter out empty values and ensure strings
                    $cleaned = array_filter($decoded, function($item) {
                        return is_string($item) && strlen(trim($item)) > 0;
                    });
                    return json_encode(array_values($cleaned));
                }
            } catch (Exception $e) {
                // Fall through to regular handling
            }
        }

        try {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                // Already proper array
                $cleaned = array_filter($decoded, function($item) {
                    return is_string($item) && strlen(trim($item)) > 0;
                });
                return json_encode(array_values($cleaned));
            }
        } catch (Exception $e) {
            // Not valid JSON, treat as string
        }

        // If it's a plain string, convert to array
        if (is_string($value)) {
            $items = array_filter(array_map('trim', explode("\n", $value)));
            return json_encode(array_values($items));
        }

        return json_encode([]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE competitors DROP CONSTRAINT IF EXISTS check_key_products_services_format");
        DB::statement("ALTER TABLE competitors DROP CONSTRAINT IF EXISTS check_key_personnel_format");
    }
};
