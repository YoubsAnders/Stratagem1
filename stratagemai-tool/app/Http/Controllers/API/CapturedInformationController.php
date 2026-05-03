<?php

namespace App\Http\Controllers\Api;

use App\Models\Keyword;
use App\Models\Competitor;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Models\CapturedInformation;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cache;
use App\Jobs\ProcessCapturedInformation;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule; // Import Rule for conditional validation

class CapturedInformationController extends Controller
{
    /**
     * Define the common validation rules for a single captured information record.
     *
     * @param array $data The data to validate.
     * @param bool $isBulkItem Flag to adjust rules for bulk context.
     * @return array
     */
    private function getValidationRules(array $data, bool $isBulkItem = false): array
    {
        return [
            'summary' => 'required|string|max:65535',
            'source' => 'nullable|string|max:255',
            'link_to_source' => 'required|url|max:2048',
            'date_published' => 'nullable|date',
            'date_captured' => 'required|date',
            'title' => 'nullable|string|max:255',
            'content_hash' => 'required|string|min:32|max:128', // Flexible hash length for future algorithms

            // Support both old and new field names
            'keyword_id' => [
                'nullable',
                'uuid',
                Rule::exists('keywords', 'id'),
                Rule::requiredIf(function () use ($data, $isBulkItem) {
                    return empty($data['competitor_id']) && empty($data['keyword_ids']) && empty($data['competitor_ids']);
                }),
            ],
            'competitor_id' => [
                'nullable',
                'uuid',
                Rule::exists('competitors', 'id'),
                Rule::requiredIf(function () use ($data, $isBulkItem) {
                    return empty($data['keyword_id']) && empty($data['keyword_ids']) && empty($data['competitor_ids']);
                }),
            ],

            // New JSON schema fields
            'keyword_ids' => 'nullable|array',
            'competitor_ids' => 'nullable|array',
            'raw_html_path' => 'nullable|string|max:2048',
            'service_id' => 'nullable|uuid|exists:services,id',

            'sentiment' => 'nullable|in:positive,negative,neutral',
            'sentiment_score' => 'nullable|numeric|between:-1,1',
            'key_entities' => 'nullable|array',
            'topic_tags' => 'nullable|array',
            'geographic_focus' => 'nullable|array',
            'source_location' => 'nullable|string|max:255',
            'language' => 'nullable|string|max:5',
            'content_type' => 'nullable|in:news_article,blog_post,social_media,press_release,forum_post,website_page,video,podcast,other',
            'original_content_s3_url' => 'nullable|url',
            'original_content_excerpt' => 'nullable|string|max:65535',
            'full_content' => 'nullable|string',
            'crawl_metadata' => 'nullable|array',
            'is_processed' => 'nullable|boolean',
        ];
    }

    /**
     * Display a listing of captured information records.
     * GET /api/captured-information
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = CapturedInformation::query();

            // Filtering
            if ($request->has('keyword_id')) {
                $query->where('monitorable_id', $request->input('keyword_id'))
                    ->where('monitorable_type', Keyword::class);
            }

            if ($request->has('competitor_id')) {
                $query->where('monitorable_id', $request->input('competitor_id'))
                    ->where('monitorable_type', Competitor::class);
            }

            if ($request->has('service_id')) {
                $query->where('service_id', $request->input('service_id'));
            }

            if ($request->has('sentiment')) {
                $query->where('sentiment', $request->input('sentiment'));
            }

            if ($request->has('language')) {
                $query->where('language', $request->input('language'));
            }

            if ($request->has('content_type')) {
                $query->where('content_type', $request->input('content_type'));
            }

            if ($request->has('source_location')) {
                $query->where('source_location', $request->input('source_location'));
            }

            if ($request->has('start_date') && $request->has('end_date')) {
                $query->whereBetween('date_captured', [$request->input('start_date'), $request->input('end_date')]);
            } elseif ($request->has('start_date')) {
                $query->where('date_captured', '>=', $request->input('start_date'));
            } elseif ($request->has('end_date')) {
                $query->where('date_captured', '<=', $request->input('end_date'));
            }

            if ($request->has('search')) {
                $searchTerm = '%' . $request->input('search') . '%';
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('summary', 'like', $searchTerm)
                        ->orWhere('title', 'like', $searchTerm)
                        ->orWhere('full_content', 'like', $searchTerm);
                });
            }

            // Sorting
            $sortBy = $request->input('sort_by', 'date_captured');
            $sortOrder = $request->input('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            // Pagination
            $perPage = $request->input('per_page', 15);
            $capturedInformation = $query->paginate($perPage);

            return response()->json($capturedInformation);
        } catch (\Exception $e) {
            Log::error('Failed to retrieve captured information records', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'An internal error occurred while retrieving captured information records.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a single captured information record
     * POST /api/captured-information
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $inputData = $request->all();
        
        // Handle case where data is sent in "data" wrapper (support both formats)
        if (isset($inputData['data']) && is_array($inputData['data']) && count($inputData['data']) === 1) {
            $recordData = $inputData['data'][0];
        } else {
            $recordData = $inputData;
        }

        $validator = Validator::make($recordData, $this->getValidationRules($recordData, false));

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        return $this->processRecords([$validator->validated()], false);
    }

    /**
     * Store multiple captured information records in bulk
     * POST /api/captured-information/bulk
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function bulkStore(Request $request): JsonResponse
    {
        $inputData = $request->all();

        // Handle new JSON schema format
        if (isset($inputData['version']) && isset($inputData['payload']['items'])) {
            // New JSON schema format
            $records = $inputData['payload']['items'];
            $requestId = $inputData['request_id'] ?? null;
            $version = $inputData['version'] ?? '1.0';
        } elseif (isset($inputData[0]) && is_array($inputData[0])) {
            $records = $inputData;
            $requestId = null;
            $version = '1.0';
        } elseif (isset($inputData['data']) && is_array($inputData['data'])) {
            $records = $inputData['data'];
            $requestId = null;
            $version = '1.0';
        } else {
            $records = [$inputData]; // Fallback for single item sent to bulk endpoint
            $requestId = null;
            $version = '1.0';
        }

        // Validate the overall structure of the bulk request
        $validator = Validator::make(['data' => $records], [
            'data' => 'required|array|min:1|max:1000',
            'data.*' => 'required|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Invalid bulk request format',
                'errors' => $validator->errors()
            ], 422);
        }

        // Validate each item in the bulk request
        foreach ($records as $index => $record) {
            $itemValidator = Validator::make($record, $this->getValidationRules($record, true));
            if ($itemValidator->fails()) {
                $errors[] = [
                    'record_index' => $index,
                    'errors' => $itemValidator->errors()->toArray()
                ];
                // Remove the failing record from the processing list
                unset($records[$index]);
            }
        }

        // If all items failed initial validation, return 422 immediately
        if (empty($records) && !empty($errors)) {
            return response()->json([
                'message' => 'All records failed initial validation during bulk upload.',
                'errors' => $errors
            ], 422);
        }

        return $this->processRecords($records, true, $errors ?? [], $requestId, $version);
    }

    /**
     * Process records (single or bulk) with duplicate checking
     *
     * @param array $records Array of data records to process.
     * @param bool $isBulk Flag indicating if this is a bulk operation.
     * @param array $initialErrors Any errors collected during initial bulk validation.
     * @param string|null $requestId Request ID for new JSON schema format.
     * @param string $version Version for new JSON schema format.
     * @return JsonResponse
     */
    private function processRecords(array $records, bool $isBulk, array $initialErrors = [], ?string $requestId = null, string $version = '1.0'): JsonResponse
    {
        $results = [];
        $errors = $initialErrors; // Start with any errors from bulkStore's initial validation
        $successCount = 0;
        $duplicateCount = 0;

        DB::beginTransaction();
        try {
            foreach ($records as $index => $record) {
                $recordData = (array)$record;

                // Set default values if not provided (before hashing and processing)
                $recordData['language'] = $recordData['language'] ?? 'en';
                $recordData['content_type'] = $recordData['content_type'] ?? 'other';
                $recordData['is_processed'] = $recordData['is_processed'] ?? false;

                // Handle field mapping from new JSON schema format
                if (isset($recordData['raw_html_path'])) {
                    $recordData['original_content_s3_url'] = $recordData['raw_html_path'];
                    unset($recordData['raw_html_path']);
                }

                // Use content_hash from Python crawler (required field)
                $contentHash = $recordData['content_hash'];

                // Determine monitorable_type and monitorable_id based on keyword_id or competitor_id
                $monitorableType = null;
                $monitorableId = null;
                $serviceId = null;

                if (isset($recordData['keyword_id'])) {
                    $monitorableType = Keyword::class;
                    $monitorableId = $recordData['keyword_id'];
                    // Fetch service_id from the keyword
                    $keyword = Keyword::find($recordData['keyword_id']);
                    $serviceId = $keyword?->service_id;
                    unset($recordData['keyword_id']);
                } elseif (isset($recordData['competitor_id'])) {
                    $monitorableType = Competitor::class;
                    $monitorableId = $recordData['competitor_id'];
                    // Fetch service_id from the competitor
                    $competitor = Competitor::find($recordData['competitor_id']);
                    $serviceId = $competitor?->service_id;
                    unset($recordData['competitor_id']);
                } elseif (isset($recordData['keyword_ids']) && !empty($recordData['keyword_ids'])) {
                    $monitorableType = Keyword::class;
                    $monitorableId = is_array($recordData['keyword_ids']) ? $recordData['keyword_ids'][0] : $recordData['keyword_ids'];
                    // Fetch service_id from the first keyword
                    $keyword = Keyword::find($monitorableId);
                    $serviceId = $keyword?->service_id;
                    unset($recordData['keyword_ids']);
                } elseif (isset($recordData['competitor_ids']) && !empty($recordData['competitor_ids'])) {
                    $monitorableType = Competitor::class;
                    $monitorableId = is_array($recordData['competitor_ids']) ? $recordData['competitor_ids'][0] : $recordData['competitor_ids'];
                    // Fetch service_id from the first competitor
                    $competitor = Competitor::find($monitorableId);
                    $serviceId = $competitor?->service_id;
                    unset($recordData['competitor_ids']);
                }

                $recordData['monitorable_type'] = $monitorableType;
                $recordData['monitorable_id'] = $monitorableId;
                
                // Set the service_id from the related keyword/competitor, or fall back to provided value
                if ($serviceId) {
                    $recordData['service_id'] = $serviceId;
                } elseif (!isset($recordData['service_id'])) {
                    $recordData['service_id'] = null;
                }

                // Check for duplicates using hash and service_id
                $duplicateQuery = CapturedInformation::where('content_hash', $contentHash);
                if ($serviceId) {
                    $duplicateQuery->where('service_id', $serviceId);
                }
                $duplicateExists = $duplicateQuery->exists();

                if ($duplicateExists) {
                    $duplicateCount++;
                    $errors[] = [
                        'record_index' => $index,
                        'errors' => ['duplicate' => ['This record already exists in the system']],
                        'link_to_source' => $recordData['link_to_source'] ?? null
                    ];
                    continue;
                }

                // Create the record
                $capturedInfo = CapturedInformation::create($recordData);
                $successCount++;

                // Update content_hashes table with the captured_information_id
                $this->updateContentHashTable($contentHash, $recordData['link_to_source'], $capturedInfo->id);

                // Update crawl status and timestamps for monitorable
                $this->updateCrawlStatusOnCapture($monitorableType, $monitorableId);

                // Clear related cache entries
                $this->clearRelatedCache($monitorableType, $monitorableId);

                // Dispatch processing job
                dispatch(new ProcessCapturedInformation($capturedInfo));

                // For single record store, commit and return immediately
                if (!$isBulk) {
                    DB::commit();
                    return response()->json([
                        'message' => 'Data captured successfully',
                        'data' => [
                            'id' => $capturedInfo->id,
                            'link_to_source' => $capturedInfo->link_to_source,
                            'date_captured' => $capturedInfo->date_captured->toISOString(),
                        ]
                    ], 201);
                }

                $results[] = [
                    'id' => $capturedInfo->id,
                    'link_to_source' => $capturedInfo->link_to_source,
                ];
            }

            DB::commit();

            // Update crawl statuses for all successfully processed items
            $this->updateBulkCrawlStatuses($records, $successCount);

            // Final response for bulk operation
            $statusCode = 200; // Default success
            $message = 'Bulk upload processed.';
            if (count($errors) > 0 && $successCount > 0) {
                $statusCode = 207; // Multi-Status
                $message = 'Some records failed to process during bulk upload.';
            } elseif (count($errors) > 0 && $successCount === 0) {
                $statusCode = 422; // Unprocessable Entity if all failed
                $message = 'All records failed to process during bulk upload.';
            }

            // Return format based on whether we have a requestId (new JSON schema format)
            if ($requestId) {
                // New JSON schema format response
                $rejected = [];
                foreach ($errors as $error) {
                    $rejected[] = [
                        'index' => $error['record_index'],
                        'error_code' => isset($error['errors']['duplicate']) ? 'DUPLICATE' : 'VALIDATION_FAILED',
                        'error_message' => is_array($error['errors']) ? json_encode($error['errors']) : $error['errors']
                    ];
                }

                return response()->json([
                    'version' => $version,
                    'request_id' => $requestId,
                    'status' => empty($rejected) ? 'accepted' : 'partial',
                    'accepted_count' => $successCount,
                    'duplicate_count' => $duplicateCount,
                    'rejected' => $rejected
                ], empty($rejected) ? 200 : 207);
            } else {
                // Legacy format response
                return response()->json([
                    'message' => $message,
                    'success_count' => $successCount,
                    'error_count' => count($errors),
                    'duplicate_count' => $duplicateCount,
                    'results' => $results,
                    'errors' => $errors
                ], $statusCode);
            }
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($isBulk ? 'Bulk upload failed due to server error' : 'Single upload failed due to server error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $records // Log the original records for debugging
            ]);

            return response()->json([
                'message' => 'An internal server error occurred during processing.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update content_hashes table with the captured_information_id
     * This links the hash from Python crawler to the actual captured record
     */
    private function updateContentHashTable(string $contentHash, string $url, string $capturedInformationId): void
    {
        try {
            // Generate URL hash for faster lookups
            $urlHash = hash('sha256', $url);
            
            // Update or insert the content hash record
            DB::table('content_hashes')->updateOrInsert(
                ['content_hash' => $contentHash],
                [
                    'url_hash' => $urlHash,
                    'captured_information_id' => $capturedInformationId,
                    'updated_at' => now(),
                    'created_at' => DB::table('content_hashes')
                        ->where('content_hash', $contentHash)
                        ->value('created_at') ?: now()
                ]
            );
            
            Log::debug('Updated content_hashes table', [
                'content_hash' => substr($contentHash, 0, 8) . '...',
                'captured_information_id' => $capturedInformationId
            ]);
            
        } catch (\Exception $e) {
            Log::error('Failed to update content_hashes table', [
                'content_hash' => substr($contentHash, 0, 8) . '...',
                'captured_information_id' => $capturedInformationId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Update crawl status to completed when data is captured
     *
     * @param string|null $monitorableType
     * @param string|null $monitorableId
     * @return void
     */
    private function updateCrawlStatusOnCapture(?string $monitorableType, ?string $monitorableId): void
    {
        if (!$monitorableType || !$monitorableId) {
            return;
        }

        try {
            // Get the monitorable instance to calculate next crawl time
            $monitorable = $monitorableType::find($monitorableId);
            if (!$monitorable) {
                Log::warning('Monitorable not found for crawl status update', [
                    'monitorable_type' => $monitorableType,
                    'monitorable_id' => $monitorableId
                ]);
                return;
            }

            // Calculate and set the next crawl time based on frequency
            $nextCrawlTime = $monitorable->getNextCrawlTime();
            
            // Update crawl status to completed and timestamps
            $monitorable->update([
                'crawl_status' => 'completed',
                'last_crawled_at' => now(),
                'next_crawl_at' => $nextCrawlTime,
                'consecutive_failures' => 0, // Reset failure count on successful capture
                'updated_at' => now()
            ]);
            
            Log::info('Updated crawl status and timestamps on data capture', [
                'monitorable_type' => $monitorableType,
                'monitorable_id' => $monitorableId,
                'crawl_status' => 'completed',
                'last_crawled_at' => now()->toISOString(),
                'next_crawl_at' => $nextCrawlTime->toISOString(),
                'fetch_frequency' => $monitorable->fetch_frequency,
                'consecutive_failures' => 0
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to update crawl status on data capture', [
                'monitorable_type' => $monitorableType,
                'monitorable_id' => $monitorableId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Update crawl statuses for bulk processed items
     *
     * @param array $records
     * @param int $successCount
     * @return void
     */
    private function updateBulkCrawlStatuses(array $records, int $successCount): void
    {
        if ($successCount === 0) {
            return;
        }

        try {
            // Collect unique monitorable IDs to avoid duplicate updates
            $keywordIds = [];
            $competitorIds = [];

            foreach ($records as $record) {
                $recordData = (array)$record;
                
                if (isset($recordData['keyword_id'])) {
                    $keywordIds[] = $recordData['keyword_id'];
                } elseif (isset($recordData['competitor_id'])) {
                    $competitorIds[] = $recordData['competitor_id'];
                } elseif (isset($recordData['keyword_ids']) && !empty($recordData['keyword_ids'])) {
                    $ids = is_array($recordData['keyword_ids']) ? $recordData['keyword_ids'] : [$recordData['keyword_ids']];
                    $keywordIds = array_merge($keywordIds, $ids);
                } elseif (isset($recordData['competitor_ids']) && !empty($recordData['competitor_ids'])) {
                    $ids = is_array($recordData['competitor_ids']) ? $recordData['competitor_ids'] : [$recordData['competitor_ids']];
                    $competitorIds = array_merge($competitorIds, $ids);
                }
            }

            // Remove duplicates
            $keywordIds = array_unique($keywordIds);
            $competitorIds = array_unique($competitorIds);

            // Update keywords in bulk
            if (!empty($keywordIds)) {
                $keywords = Keyword::whereIn('id', $keywordIds)->get();
                foreach ($keywords as $keyword) {
                    $nextCrawlTime = $keyword->getNextCrawlTime();
                    $keyword->update([
                        'crawl_status' => 'completed',
                        'last_crawled_at' => now(),
                        'next_crawl_at' => $nextCrawlTime,
                        'consecutive_failures' => 0,
                        'updated_at' => now()
                    ]);
                }
                
                Log::info('Bulk updated keyword crawl statuses', [
                    'count' => count($keywords),
                    'keyword_ids' => $keywordIds
                ]);
            }

            // Update competitors in bulk
            if (!empty($competitorIds)) {
                $competitors = Competitor::whereIn('id', $competitorIds)->get();
                foreach ($competitors as $competitor) {
                    $nextCrawlTime = $competitor->getNextCrawlTime();
                    $competitor->update([
                        'crawl_status' => 'completed',
                        'last_crawled_at' => now(),
                        'next_crawl_at' => $nextCrawlTime,
                        'consecutive_failures' => 0,
                        'updated_at' => now()
                    ]);
                }
                
                Log::info('Bulk updated competitor crawl statuses', [
                    'count' => count($competitors),
                    'competitor_ids' => $competitorIds
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Failed to update bulk crawl statuses', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'success_count' => $successCount
            ]);
        }
    }

    /**
     * Clear related cache entries when new data is captured
     */
    private function clearRelatedCache($monitorableType, $monitorableId)
    {
        try {
            // Clear general captured data stats cache
            $userId = auth()->id();
            
            // Clear captured data stats cache
            $cacheKey = "captured_data_stats_{$userId}";
            Cache::forget($cacheKey);
            
            // Note: For crawl results stats cache, we'd need to know the job ID
            // This is a limitation, but the cache will expire naturally (5 minutes)
            
        } catch (\Exception $e) {
            Log::warning('Error clearing related cache', [
                'monitorable_type' => $monitorableType,
                'monitorable_id' => $monitorableId,
                'error' => $e->getMessage()
            ]);
        }
    }
}
