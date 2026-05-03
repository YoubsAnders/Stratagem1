<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CapturedInformation;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RssEntryController extends Controller
{
    public function storeBatch(Request $request): JsonResponse
    {
        try {
            $data = $request->all();
            $entries = $data['entries'] ?? [];
            $keywordId = $data['keyword_id'] ?? null;
            $competitorId = $data['competitor_id'] ?? null;

            Log::info('RSS Batch received', [
                'total_entries' => count($entries),
                'keyword_id' => $keywordId,
            ]);

            $new = 0;
            $duplicates = 0;
            $errors = 0;

            foreach ($entries as $entry) {
                try {
                    // Extract URL from link field
                    $url = $entry['link'] ?? $entry['url'] ?? null;
                    
                    // Extract data from canonical_rss_data if available
                    $canonical = $entry['canonical_rss_data'] ?? [];
                    $title = $canonical['title'] ?? $entry['title'] ?? 'No title';
                    $summary = $canonical['summary'] ?? $entry['summary'] ?? $title;
                    $source = $canonical['source'] ?? $entry['source'] ?? $data['feed_source'] ?? 'google_news_rss';
                    $published = $entry['published'] ?? now()->toISOString();
                    
                    // Generate hash
                    $hash = $entry['hash'] ?? md5($url . $title);

                    if (!$url) continue;

                    // Clean summary from HTML tags
                    $summary = strip_tags($summary);
                    if (empty($summary)) $summary = $title;

                    // Check duplicate
                    $exists = CapturedInformation::where('content_hash', $hash)
                        ->orWhere('link_to_source', $url)
                        ->exists();

                    if ($exists) {
                        $duplicates++;
                        continue;
                    }

                    // Determine monitorable
                    $monitorableType = 'App\Models\Keyword';
                    $monitorableId = $keywordId;
                    if (!$keywordId && $competitorId) {
                        $monitorableType = 'App\Models\Competitor';
                        $monitorableId = $competitorId;
                    }
                    if (!$keywordId && !$competitorId) {
                        // Use first available keyword as fallback
                        $firstKeyword = \App\Models\Keyword::first();
                        $monitorableType = 'App\Models\Keyword';
                        $monitorableId = $firstKeyword ? $firstKeyword->id : null;
                    }

                    CapturedInformation::create([
                        'id' => Str::uuid(),
                        'title' => substr($title, 0, 255),
                        'summary' => substr($summary, 0, 65535),
                        'link_to_source' => $url,
                        'source' => substr($source, 0, 255),
                        'date_published' => $published,
                        'date_captured' => now(),
                        'content_hash' => $hash,
                        'monitorable_type' => $monitorableType,
                        'monitorable_id' => $monitorableId,
                        'content_type' => 'news_article',
                        'sentiment' => 'neutral',
                        'is_processed' => false,
                        'language' => $data['feed_language'] ?? 'fr',
                    ]);

                    $new++;
                    Log::info("Saved article: {$title}");

                } catch (\Exception $e) {
                    Log::error('RSS entry error: ' . $e->getMessage());
                    $errors++;
                }
            }

            Log::info("RSS batch done: new={$new}, duplicates={$duplicates}, errors={$errors}");

            return response()->json([
                'success' => true,
                'summary' => [
                    'new_entries_count' => $new,
                    'duplicate_entries_count' => $duplicates,
                    'errors_count' => $errors,
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('RSS batch error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}