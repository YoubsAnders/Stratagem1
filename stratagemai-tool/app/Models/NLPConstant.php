<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class NLPConstant extends Model
{
    protected $table = 'nlp_constants';
    
    protected $fillable = [
        'category',
        'language', 
        'key',
        'value',
        'description',
        'is_active'
    ];

    protected $casts = [
        'value' => 'array',
        'is_active' => 'boolean'
    ];

    /**
     * Get maritime terms for a specific language
     */
    public static function getMaritimeTerms(string $language = 'en'): array
    {
        return Cache::remember(
            "nlp_maritime_terms_{$language}",
            3600, // Cache for 1 hour
            fn() => self::where('category', 'maritime_terms')
                ->where('language', $language)
                ->where('is_active', true)
                ->pluck('value')
                ->flatten()
                ->toArray()
        );
    }

    /**
     * Get French translations for semantic matching
     */
    public static function getFrenchTranslations(): array
    {
        return Cache::remember(
            'nlp_french_translations',
            3600,
            fn() => self::where('category', 'french_translations')
                ->where('is_active', true)
                ->pluck('value', 'key')
                ->toArray()
        );
    }

    /**
     * Get maritime tier translations
     */
    public static function getMaritimeTierTranslations(): array
    {
        return Cache::remember(
            'nlp_maritime_tier_translations',
            3600,
            fn() => self::where('category', 'maritime_tier_translations')
                ->where('key', 'translations')
                ->where('is_active', true)
                ->value('value') ?? []
        );
    }

    /**
     * Get business tier translations
     */
    public static function getBusinessTierTranslations(): array
    {
        return Cache::remember(
            'nlp_business_tier_translations',
            3600,
            fn() => self::where('category', 'french_translations')
                ->where('key', 'business_tier')
                ->where('is_active', true)
                ->value('value') ?? []
        );
    }

    /**
     * Get general tier translations
     */
    public static function getGeneralTierTranslations(): array
    {
        return Cache::remember(
            'nlp_general_tier_translations',
            3600,
            fn() => self::where('category', 'french_translations')
                ->where('key', 'general_tier')
                ->where('is_active', true)
                ->value('value') ?? []
        );
    }

    /**
     * Get context detection indicators
     */
    public static function getContextIndicators(): array
    {
        return Cache::remember(
            'nlp_context_indicators',
            3600,
            function() {
                $record = self::where('category', 'context_detection')
                    ->where('is_active', true)
                    ->first();
                
                if ($record && $record->value) {
                    return $record->value;
                }
                
                return [];
            }
        );
    }

    /**
     * Get semantic thresholds
     */
    public static function getSemanticThresholds(): array
    {
        return Cache::remember(
            'nlp_semantic_thresholds',
            3600,
            fn() => self::where('category', 'semantic_thresholds')
                ->where('is_active', true)
                ->pluck('value', 'key')
                ->toArray()
        );
    }

    /**
     * Get maritime boost terms
     */
    public static function getMaritimeBoostTerms(): array
    {
        return Cache::remember(
            'nlp_maritime_boost_terms',
            3600,
            fn() => self::where('category', 'maritime_boost_terms')
                ->where('is_active', true)
                ->pluck('value')
                ->flatten()
                ->toArray()
        );
    }

    /**
     * Get additional maritime context for TF-IDF training
     */
    public static function getAdditionalMaritimeContext(): array
    {
        return Cache::remember(
            'nlp_additional_maritime_context',
            3600,
            fn() => self::where('category', 'additional_maritime_context')
                ->where('is_active', true)
                ->pluck('value')
                ->flatten()
                ->toArray()
        );
    }


    /**
     * Clear all NLP constants cache
     */
    public static function clearCache(): void
    {
        Cache::forget('nlp_maritime_terms_en');
        Cache::forget('nlp_maritime_terms_fr');
        Cache::forget('nlp_french_translations');
        Cache::forget('nlp_maritime_tier_translations');
        Cache::forget('nlp_business_tier_translations');
        Cache::forget('nlp_general_tier_translations');
        Cache::forget('nlp_context_indicators');
        Cache::forget('nlp_maritime_boost_terms');
        Cache::forget('nlp_additional_maritime_context');
        Cache::forget('nlp_semantic_thresholds');
    }
}