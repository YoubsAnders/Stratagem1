<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\NLPConstant;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class NLPConstantsController extends Controller
{
    /**
     * Get maritime terms for a specific language
     */
    public function getMaritimeTerms(Request $request): JsonResponse
    {
        $language = $request->get('language', 'en');
        $terms = NLPConstant::getMaritimeTerms($language);
        
        return response()->json([
            'success' => true,
            'data' => [
                'language' => $language,
                'terms' => $terms,
                'count' => count($terms)
            ]
        ]);
    }

    /**
     * Get French translations for semantic matching
     */
    public function getFrenchTranslations(): JsonResponse
    {
        $translations = NLPConstant::getFrenchTranslations();
        
        return response()->json([
            'success' => true,
            'data' => [
                'translations' => $translations,
                'count' => count($translations)
            ]
        ]);
    }

    /**
     * Get maritime tier translations
     */
    public function getMaritimeTierTranslations(): JsonResponse
    {
        $translations = NLPConstant::getMaritimeTierTranslations();
        
        return response()->json([
            'success' => true,
            'data' => [
                'translations' => $translations,
                'count' => count($translations)
            ]
        ]);
    }

    /**
     * Get business tier translations
     */
    public function getBusinessTierTranslations(): JsonResponse
    {
        $translations = NLPConstant::getBusinessTierTranslations();
        
        return response()->json([
            'success' => true,
            'data' => [
                'translations' => $translations,
                'count' => count($translations)
            ]
        ]);
    }

    /**
     * Get general tier translations
     */
    public function getGeneralTierTranslations(): JsonResponse
    {
        $translations = NLPConstant::getGeneralTierTranslations();
        
        return response()->json([
            'success' => true,
            'data' => [
                'translations' => $translations,
                'count' => count($translations)
            ]
        ]);
    }

    /**
     * Get context detection indicators
     */
    public function getContextIndicators(): JsonResponse
    {
        $indicators = NLPConstant::getContextIndicators();
        
        return response()->json([
            'success' => true,
            'data' => [
                'indicators' => $indicators,
                'count' => count($indicators)
            ]
        ]);
    }

    /**
     * Get maritime boost terms
     */
    public function getMaritimeBoostTerms(): JsonResponse
    {
        $terms = NLPConstant::getMaritimeBoostTerms();
        
        return response()->json([
            'success' => true,
            'data' => [
                'terms' => $terms,
                'count' => count($terms)
            ]
        ]);
    }

    /**
     * Get additional maritime context for TF-IDF training
     */
    public function getAdditionalMaritimeContext(): JsonResponse
    {
        $context = NLPConstant::getAdditionalMaritimeContext();
        
        return response()->json([
            'success' => true,
            'data' => [
                'context' => $context,
                'count' => count($context)
            ]
        ]);
    }

    /**
     * Get semantic matching thresholds
     */
    public function getSemanticThresholds(): JsonResponse
    {
        $thresholds = NLPConstant::getSemanticThresholds();
        
        return response()->json([
            'success' => true,
            'data' => [
                'thresholds' => $thresholds,
                'count' => count($thresholds)
            ]
        ]);
    }

    /**
     * Get all NLP constants (for debugging/admin purposes)
     */
    public function getAll(): JsonResponse
    {
        $constants = NLPConstant::where('is_active', true)
            ->orderBy('category')
            ->orderBy('language')
            ->orderBy('key')
            ->get()
            ->groupBy('category');

        return response()->json([
            'success' => true,
            'data' => $constants
        ]);
    }

    /**
     * Clear NLP constants cache
     */
    public function clearCache(): JsonResponse
    {
        NLPConstant::clearCache();
        
        return response()->json([
            'success' => true,
            'message' => 'NLP constants cache cleared successfully'
        ]);
    }
}
   