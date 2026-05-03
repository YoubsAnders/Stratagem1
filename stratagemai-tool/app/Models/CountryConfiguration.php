<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class CountryConfiguration extends Model
{
    use HasFactory;

    protected $fillable = [
        'country_code',
        'country_name',
        'is_active',
        'settings',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'settings' => 'array',
    ];

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Helper methods
    public static function getActiveCountry()
    {
        return Cache::remember('active_country', 3600, function () {
            return static::active()->first();
        });
    }

    public static function getAllowedCountries()
    {
        return [
            'CM' => [
                'name' => 'Cameroun',
                'flag' => '🇨🇲',
                'currency' => 'XAF',
                'language' => 'fr',
            ],
            'CF' => [
                'name' => 'République Centrafricaine',
                'flag' => '🇨🇫',
                'currency' => 'XAF',
                'language' => 'fr',
            ],
            'TD' => [
                'name' => 'Tchad',
                'flag' => '🇹🇩',
                'currency' => 'XAF',
                'language' => 'fr',
            ],
        ];
    }

    public static function switchToCountry($countryCode)
    {
        // Désactiver tous les pays
        static::query()->update(['is_active' => false]);

        // Activer le pays sélectionné
        $country = static::where('country_code', $countryCode)->first();

        if (!$country) {
            // Créer le pays s'il n'existe pas
            $allowedCountries = static::getAllowedCountries();
            if (!isset($allowedCountries[$countryCode])) {
                throw new \InvalidArgumentException("Pays non autorisé: {$countryCode}");
            }

            $country = static::create([
                'country_code' => $countryCode,
                'country_name' => $allowedCountries[$countryCode]['name'],
                'is_active' => true,
                'settings' => $allowedCountries[$countryCode],
                'created_by' => auth()->id(),
            ]);
        } else {
            $country->update(['is_active' => true]);
        }

        // Vider le cache
        Cache::forget('active_country');

        return $country;
    }
}