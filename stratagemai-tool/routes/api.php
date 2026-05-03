<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\KeywordController;
use App\Http\Controllers\Api\CompetitorController;
use App\Http\Controllers\Api\CapturedInformationController;
use App\Http\Controllers\Api\CrawlerApiController;
use App\Http\Controllers\Api\HealthCheckController;
use App\Http\Controllers\API\NLPConstantsController;
use App\Http\Controllers\Api\DuplicateController;
use App\Http\Controllers\Api\CrawlController;
use App\Http\Controllers\Api\ContinuousCrawlerController;
use App\Http\Controllers\Api\CrawlerStatsController; 

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned to the "api" middleware group. Enjoy building your API!
|
*/


// API Version 1 Group
Route::prefix('v1')->group(function () {

    // Health check endpoint (no auth required)
    Route::get('/health', [HealthCheckController::class, 'index']); // Using the new HealthCheckController

    
    // Crawler API endpoints (requires authentication)
    Route::middleware('auth:sanctum')->group(function () {

	Route::post('/rss-entries/store-batch', [App\Http\Controllers\Api\RssEntryController::class, 'storeBatch']);

        // Keywords Resource
        Route::apiResource('keywords', KeywordController::class)->only(['index']); // GET /api/v1/keywords for configurations

        // Competitors Resource
        Route::apiResource('competitors', CompetitorController::class)->only(['index']); // GET /api/v1/competitors for configurations

        // Captured Information Resource
        Route::get('captured-information', [CapturedInformationController::class, 'index']);
        Route::post('crawler/captured-information/single', [CapturedInformationController::class, 'store']); // POST /api/v1/crawler/captured-information/single); 
        Route::post('crawler/captured-information/bulk', [CapturedInformationController::class, 'bulkStore']); // POST /api/v1/crawler/captured-information/bulk)->only(['bulkStore']); 

        // Crawler Stats API endpoints
        Route::prefix('crawler-stats')->group(function () {
            Route::post('/realtime', [CrawlerStatsController::class, 'updateRealtimeStats']); // POST /api/v1/crawler-stats/realtime
            Route::get('/realtime', [CrawlerStatsController::class, 'getRealtimeStats']); // GET /api/v1/crawler-stats/realtime
            Route::get('/legacy', [CrawlerStatsController::class, 'getLegacyStats']); // GET /api/v1/crawler-stats/legacy
        });

        // Crawler API endpoints
        Route::prefix('crawler')->group(function () {
            Route::get('/overview', [CrawlerApiController::class, 'getOverview']); // GET /api/v1/crawler/overview
            Route::get('/stats', [CrawlerApiController::class, 'getStats']); // GET /api/v1/crawler/stats
            Route::get('/charts', [CrawlerApiController::class, 'getChartData']); // GET /api/v1/crawler/charts
            Route::get('/health', [CrawlerApiController::class, 'getHealth']); // GET /api/v1/crawler/health
        });

        // Crawler Job Management API routes
        Route::prefix('crawler-jobs')->group(function () {
            Route::post('/', [\App\Http\Controllers\Api\CrawlerJobController::class, 'createJob']);
            Route::get('/', [\App\Http\Controllers\Api\CrawlerJobController::class, 'getJobs']);
            Route::get('/stats', [\App\Http\Controllers\Api\CrawlerJobController::class, 'getJobStats']);
            Route::get('/{jobId}', [\App\Http\Controllers\Api\CrawlerJobController::class, 'getJob']);
            Route::put('/{jobId}/progress', [\App\Http\Controllers\Api\CrawlerJobController::class, 'updateJobProgress']);
            Route::put('/{jobId}/start', [\App\Http\Controllers\Api\CrawlerJobController::class, 'markJobAsStarted']);
            Route::put('/{jobId}/complete', [\App\Http\Controllers\Api\CrawlerJobController::class, 'markJobAsCompleted']);
            Route::put('/{jobId}/fail', [\App\Http\Controllers\Api\CrawlerJobController::class, 'markJobAsFailed']);
            Route::put('/{jobId}/cancel', [\App\Http\Controllers\Api\CrawlerJobController::class, 'markJobAsCancelled']);
            Route::post('/{jobId}/rerun', [\App\Http\Controllers\Api\CrawlerJobController::class, 'rerunJob']);
            Route::post('/{jobId}/stop', [\App\Http\Controllers\Api\CrawlerJobController::class, 'stopJob']);
        });

        
        // NLP Constants API endpoints (for crawler configuration)
        Route::prefix('nlp-constants')->group(function () {
            Route::get('/maritime-terms', [NLPConstantsController::class, 'getMaritimeTerms']);
            Route::get('/french-translations', [NLPConstantsController::class, 'getFrenchTranslations']);
            Route::get('/maritime-tier-translations', [NLPConstantsController::class, 'getMaritimeTierTranslations']);
            Route::get('/business-tier-translations', [NLPConstantsController::class, 'getBusinessTierTranslations']);
            Route::get('/general-tier-translations', [NLPConstantsController::class, 'getGeneralTierTranslations']);
            Route::get('/context-indicators', [NLPConstantsController::class, 'getContextIndicators']);
            Route::get('/maritime-boost-terms', [NLPConstantsController::class, 'getMaritimeBoostTerms']);
            Route::get('/additional-maritime-context', [NLPConstantsController::class, 'getAdditionalMaritimeContext']);
            Route::get('/semantic-thresholds', [NLPConstantsController::class, 'getSemanticThresholds']);
            Route::get('/all', [NLPConstantsController::class, 'getAll']);
            Route::post('/clear-cache', [NLPConstantsController::class, 'clearCache']);
        });

        // Duplicate Detection API endpoints (for crawler duplicate checking)
        Route::prefix('duplicate')->group(function () {
            Route::post('/check', [DuplicateController::class, 'checkDuplicate']);
            Route::post('/check-similarity', [DuplicateController::class, 'checkSimilarity']);
            Route::post('/save-hash', [DuplicateController::class, 'saveContentHash']);
            Route::post('/cleanup', [DuplicateController::class, 'cleanupOldHashes']);
            Route::post('/cleanup-orphaned', [DuplicateController::class, 'cleanupOrphanedHashes']);
        });

        // Crawl API Routes
        Route::prefix('crawl')->group(function () {
            Route::post('/start-batch', [CrawlController::class, 'startBatchCrawl']);
            Route::get('/status/{jobId}', [CrawlController::class, 'getJobStatus']);
            Route::get('/progress/{jobId}', [CrawlController::class, 'getJobProgress']);
            Route::get('/stream/{jobId}', [CrawlController::class, 'streamJobUpdates'])->name('api.crawl.stream');
            Route::get('/jobs', [CrawlController::class, 'listJobs']);
            Route::post('/cancel/{jobId}', [CrawlController::class, 'cancelJob']);
            Route::get('/health', [CrawlController::class, 'healthCheck']);
            Route::get('/resources', [CrawlController::class, 'getResourceStatus']);
        });

        // Continuous Crawler API endpoints (requires authentication)
        Route::prefix('continuous-crawler')->group(function () {
            Route::get('/config', [ContinuousCrawlerController::class, 'getConfig'])->name('api.v1.continuous-crawler.config');
            Route::post('/config', [ContinuousCrawlerController::class, 'updateConfig'])->name('api.v1.continuous-crawler.config.update');
            Route::get('/targets', [ContinuousCrawlerController::class, 'getTargets'])->name('api.v1.continuous-crawler.targets');
            Route::post('/update-statuses', [ContinuousCrawlerController::class, 'updateStatuses'])->name('api.v1.continuous-crawler.update-statuses');
            Route::post('/update-successful', [ContinuousCrawlerController::class, 'updateSuccessful'])->name('api.v1.continuous-crawler.update-successful');
            Route::post('/update-empty', [ContinuousCrawlerController::class, 'updateEmpty'])->name('api.v1.continuous-crawler.update-empty');
            Route::post('/update-failed', [ContinuousCrawlerController::class, 'updateFailed'])->name('api.v1.continuous-crawler.update-failed');
            Route::post('/execution-start', [ContinuousCrawlerController::class, 'createExecutionRecord'])->name('api.v1.continuous-crawler.execution-start');
            Route::put('/execution-update/{execution_id}', [ContinuousCrawlerController::class, 'updateExecutionRecord'])->name('api.v1.continuous-crawler.execution-update');
            Route::post('/execution-result', [ContinuousCrawlerController::class, 'storeExecutionResult'])->name('api.v1.continuous-crawler.execution-result');
            Route::post('/notification', [ContinuousCrawlerController::class, 'sendNotification'])->name('api.v1.continuous-crawler.notification');
            Route::get('/executions', [ContinuousCrawlerController::class, 'getExecutions'])->name('api.v1.continuous-crawler.executions');
            Route::get('/notifications', [ContinuousCrawlerController::class, 'getNotifications'])->name('api.v1.continuous-crawler.notifications');
            Route::post('/notifications/{id}/read', [ContinuousCrawlerController::class, 'markNotificationRead'])->name('api.v1.continuous-crawler.notifications.read');
    });

    });

    // Example of a user route (if you have authentication)
    Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
        return $request->user();
    });
});
