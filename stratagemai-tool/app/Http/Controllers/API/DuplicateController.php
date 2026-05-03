<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DuplicateController extends Controller
{
    /**
     * Check if content already exists in the lightweight duplicate table
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkDuplicate(Request $request)
    {
        $request->validate([
            'content_hash' => 'required|string|min:32|max:128', // Flexible hash length
            'url_hash' => 'nullable|string|min:32|max:128'
        ]);

        try {
            $contentHash = $request->input('content_hash');
            $urlHash = $request->input('url_hash');

            $query = DB::table('content_hashes')
                ->where('content_hash', $contentHash);

            if ($urlHash) {
                $query->orWhere('url_hash', $urlHash);
            }

            $existing = $query->first();

            Log::debug('Duplicate check', [
                'content_hash' => substr($contentHash, 0, 8) . '...',
                'url_hash' => $urlHash ? substr($urlHash, 0, 8) . '...' : null,
                'exists' => $existing !== null
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'exists' => $existing !== null,
                    'content_hash' => $contentHash,
                    'url_hash' => $urlHash,
                    'created_at' => $existing->created_at ?? null
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Duplicate check failed', [
                'error' => $e->getMessage(),
                'content_hash' => substr($request->input('content_hash', ''), 0, 8) . '...'
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Duplicate check failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Save content hash to lightweight duplicate table for future duplicate detection
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function saveContentHash(Request $request)
    {
        $request->validate([
            'content_hash' => 'required|string|min:32|max:128', // Flexible hash length
            'url_hash' => 'required|string|min:32|max:128',
            'captured_information_id' => 'nullable|uuid|exists:captured_information,id',
            'created_at' => 'nullable|date'
        ]);

        try {
            $contentHash = $request->input('content_hash');
            $urlHash = $request->input('url_hash');
            $capturedInformationId = $request->input('captured_information_id');
            $createdAt = $request->input('created_at', now());

            // Check if already exists to avoid duplicate key errors
            $existing = DB::table('content_hashes')
                ->where('content_hash', $contentHash)
                ->first();

            if ($existing) {
                // Update existing record with captured_information_id if provided
                if ($capturedInformationId && !$existing->captured_information_id) {
                    DB::table('content_hashes')
                        ->where('id', $existing->id)
                        ->update(['captured_information_id' => $capturedInformationId]);
                    
                    Log::debug('Content hash updated with captured_information_id', [
                        'content_hash' => substr($contentHash, 0, 8) . '...',
                        'existing_id' => $existing->id,
                        'captured_information_id' => $capturedInformationId
                    ]);
                }

                Log::debug('Content hash already exists', [
                    'content_hash' => substr($contentHash, 0, 8) . '...',
                    'existing_id' => $existing->id,
                    'captured_information_id' => $capturedInformationId
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Content hash already exists',
                    'data' => [
                        'id' => $existing->id,
                        'content_hash' => $contentHash,
                        'url_hash' => $urlHash,
                        'captured_information_id' => $capturedInformationId,
                        'created_at' => $existing->created_at
                    ]
                ]);
            }

            $id = DB::table('content_hashes')->insertGetId([
                'content_hash' => $contentHash,
                'url_hash' => $urlHash,
                'captured_information_id' => $capturedInformationId,
                'created_at' => $createdAt
            ]);

            Log::debug('Content hash saved', [
                'id' => $id,
                'content_hash' => substr($contentHash, 0, 8) . '...',
                'url_hash' => substr($urlHash, 0, 8) . '...',
                'captured_information_id' => $capturedInformationId
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Content hash saved successfully',
                'data' => [
                    'id' => $id,
                    'content_hash' => $contentHash,
                    'url_hash' => $urlHash,
                    'captured_information_id' => $capturedInformationId,
                    'created_at' => $createdAt
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to save content hash', [
                'error' => $e->getMessage(),
                'content_hash' => substr($request->input('content_hash', ''), 0, 8) . '...'
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to save content hash: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check for similar content using fuzzy matching
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkSimilarity(Request $request)
    {
        $request->validate([
            'content' => 'required|string',
            'title' => 'required|string',
            'url_hash' => 'nullable|string|size:64'
        ]);

        try {
            $content = $request->input('content');
            $title = $request->input('title');
            $urlHash = $request->input('url_hash');

            // Normalize content for similarity comparison
            $normalizedContent = $this->normalizeContentForSimilarity($content, $title);
            
            // Optimized similarity checking - only check recent content with sampling
            $existingHashes = DB::table('content_hashes')
                ->where('created_at', '>=', now()->subMonths(1)) // Reduced to 1 month for performance
                ->orderBy('created_at', 'desc')
                ->limit(100) // Limit to 100 most recent records for performance
                ->get();

            $bestMatch = null;
            $bestSimilarity = 0.0;
            $similarityThreshold = 0.8; // 80% similarity threshold

            // Early exit optimization - if we find a very high similarity, stop
            foreach ($existingHashes as $existing) {
                $similarity = $this->calculateSimpleSimilarity($normalizedContent, $existing->content_hash);
                
                if ($similarity > $bestSimilarity && $similarity >= $similarityThreshold) {
                    $bestSimilarity = $similarity;
                    $bestMatch = $existing;
                    
                    // Early exit if we find a very high similarity match
                    if ($similarity >= 0.95) {
                        break;
                    }
                }
            }

            Log::debug('Similarity check completed', [
                'title' => substr($title, 0, 30) . '...',
                'best_similarity' => $bestSimilarity,
                'has_match' => $bestMatch !== null
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'exists' => $bestMatch !== null,
                    'similarity_score' => $bestSimilarity,
                    'best_match' => $bestMatch ? [
                        'id' => $bestMatch->id,
                        'content_hash' => $bestMatch->content_hash,
                        'url_hash' => $bestMatch->url_hash,
                        'created_at' => $bestMatch->created_at
                    ] : null
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Similarity check failed', [
                'error' => $e->getMessage(),
                'title' => substr($request->input('title', ''), 0, 30) . '...'
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Similarity check failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Normalize content for similarity comparison
     */
    private function normalizeContentForSimilarity(string $content, string $title): string
    {
        $combined = strtolower($title . ' ' . $content);
        
        // Remove HTML tags
        $combined = strip_tags($combined);
        
        // Remove extra whitespace
        $combined = preg_replace('/\s+/', ' ', $combined);
        
        // Remove punctuation
        $combined = preg_replace('/[^\w\s]/', ' ', $combined);
        
        // Remove stop words
        $stopWords = ['the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with', 'by'];
        $words = explode(' ', $combined);
        $filteredWords = array_filter($words, function($word) use ($stopWords) {
            return !in_array($word, $stopWords) && strlen($word) > 2;
        });
        
        return implode(' ', $filteredWords);
    }

    /**
     * Calculate simple similarity between two content strings
     */
    private function calculateSimpleSimilarity(string $content1, string $content2): float
    {
        // This is a simplified similarity calculation
        // In production, you'd want to use more sophisticated algorithms
        $words1 = array_unique(explode(' ', $content1));
        $words2 = array_unique(explode(' ', $content2));
        
        if (empty($words1) || empty($words2)) {
            return 0.0;
        }
        
        $intersection = array_intersect($words1, $words2);
        $union = array_unique(array_merge($words1, $words2));
        
        return count($intersection) / count($union);
    }

    /**
     * Clean up old content hashes (optional maintenance endpoint)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function cleanupOldHashes(Request $request)
    {
        $request->validate([
            'months_old' => 'required|integer|min:1|max:24'
        ]);

        try {
            $monthsOld = $request->input('months_old');
            $cutoffDate = now()->subMonths($monthsOld);

            $deletedCount = DB::table('content_hashes')
                ->where('created_at', '<', $cutoffDate)
                ->delete();

            Log::info('Content hashes cleanup completed', [
                'months_old' => $monthsOld,
                'deleted_count' => $deletedCount,
                'cutoff_date' => $cutoffDate
            ]);

            return response()->json([
                'success' => true,
                'message' => "Cleaned up {$deletedCount} old content hashes",
                'data' => [
                    'deleted_count' => $deletedCount,
                    'cutoff_date' => $cutoffDate,
                    'months_old' => $monthsOld
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Content hashes cleanup failed', [
                'error' => $e->getMessage(),
                'months_old' => $request->input('months_old')
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Cleanup failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Clean up orphaned content hashes (hashes without corresponding captured data)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function cleanupOrphanedHashes(Request $request)
    {
        try {
            // Count orphaned hashes
            $orphanedCount = DB::table('content_hashes')
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                          ->from('captured_information')
                          ->whereColumn('captured_information.content_hash', 'content_hashes.content_hash');
                })
                ->count();

            if ($orphanedCount === 0) {
                return response()->json([
                    'success' => true,
                    'message' => 'No orphaned content hashes found',
                    'data' => [
                        'orphaned_count' => 0,
                        'deleted_count' => 0
                    ]
                ]);
            }

            // Delete orphaned hashes
            $deletedCount = DB::table('content_hashes')
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                          ->from('captured_information')
                          ->whereColumn('captured_information.content_hash', 'content_hashes.content_hash');
                })
                ->delete();

            Log::info('Orphaned content hashes cleanup completed', [
                'orphaned_count' => $orphanedCount,
                'deleted_count' => $deletedCount
            ]);

            return response()->json([
                'success' => true,
                'message' => "Cleaned up {$deletedCount} orphaned content hashes",
                'data' => [
                    'orphaned_count' => $orphanedCount,
                    'deleted_count' => $deletedCount
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Orphaned content hashes cleanup failed', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Cleanup failed: ' . $e->getMessage()
            ], 500);
        }
    }
}
