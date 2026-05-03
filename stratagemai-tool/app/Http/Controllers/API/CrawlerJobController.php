<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CrawlJobService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class CrawlerJobController extends Controller
{
    protected CrawlJobService $jobService;

    public function __construct(CrawlJobService $jobService)
    {
        $this->jobService = $jobService;
    }

    /**
     * Create a new crawler job
     */
    public function createJob(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'job_id' => 'required|string|max:255',
            'keywords' => 'array',
            'competitors' => 'array',
            'metadata' => 'array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            $job = $this->jobService->createJob(
                $request->input('job_id'),
                $request->input('keywords', []),
                $request->input('competitors', []),
                $request->input('metadata', [])
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Job created successfully',
                'data' => $job->toArray()
            ], 201);

        } catch (\Exception $e) {
            Log::error('Error creating crawler job', [
                'error' => $e->getMessage(),
                'job_id' => $request->input('job_id')
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create job'
            ], 500);
        }
    }

    /**
     * Get job by ID
     */
    public function getJob(string $jobId): JsonResponse
    {
        try {
            $job = $this->jobService->getJob($jobId);

            if (!$job) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Job not found'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'data' => $job->toArray()
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting crawler job', [
                'error' => $e->getMessage(),
                'job_id' => $jobId
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get job'
            ], 500);
        }
    }

    /**
     * Update job progress
     */
    public function updateJobProgress(Request $request, string $jobId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'progress' => 'required|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            $success = $this->jobService->updateJobProgress($jobId, $request->input('progress'));

            if (!$success) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Job not found'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Job progress updated'
            ]);

        } catch (\Exception $e) {
            Log::error('Error updating job progress', [
                'error' => $e->getMessage(),
                'job_id' => $jobId
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update job progress'
            ], 500);
        }
    }

    /**
     * Mark job as started
     */
    public function markJobAsStarted(string $jobId): JsonResponse
    {
        try {
            $success = $this->jobService->markJobAsStarted($jobId);

            if (!$success) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Job not found'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Job marked as started'
            ]);

        } catch (\Exception $e) {
            Log::error('Error marking job as started', [
                'error' => $e->getMessage(),
                'job_id' => $jobId
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to mark job as started'
            ], 500);
        }
    }

    /**
     * Mark job as completed
     */
    public function markJobAsCompleted(string $jobId): JsonResponse
    {
        try {
            $success = $this->jobService->markJobAsCompleted($jobId);

            if (!$success) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Job not found'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Job marked as completed'
            ]);

        } catch (\Exception $e) {
            Log::error('Error marking job as completed', [
                'error' => $e->getMessage(),
                'job_id' => $jobId
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to mark job as completed'
            ], 500);
        }
    }

    /**
     * Mark job as failed
     */
    public function markJobAsFailed(Request $request, string $jobId): JsonResponse
    {
        try {
            $errorMessage = $request->input('error_message');
            $success = $this->jobService->markJobAsFailed($jobId, $errorMessage);

            if (!$success) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Job not found'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Job marked as failed'
            ]);

        } catch (\Exception $e) {
            Log::error('Error marking job as failed', [
                'error' => $e->getMessage(),
                'job_id' => $jobId
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to mark job as failed'
            ], 500);
        }
    }

    /**
     * Mark job as cancelled
     */
    public function markJobAsCancelled(string $jobId): JsonResponse
    {
        try {
            $success = $this->jobService->markJobAsCancelled($jobId);

            if (!$success) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Job not found'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Job marked as cancelled'
            ]);

        } catch (\Exception $e) {
            Log::error('Error marking job as cancelled', [
                'error' => $e->getMessage(),
                'job_id' => $jobId
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to mark job as cancelled'
            ], 500);
        }
    }

    /**
     * Get all jobs
     */
    public function getJobs(Request $request): JsonResponse
    {
        try {
            $filters = $request->only(['status', 'date_from', 'date_to', 'limit']);
            $jobs = $this->jobService->getJobs($filters);

            return response()->json([
                'status' => 'success',
                'data' => $jobs->toArray()
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting jobs', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get jobs'
            ], 500);
        }
    }

    /**
     * Get job statistics
     */
    public function getJobStats(): JsonResponse
    {
        try {
            $stats = $this->jobService->getJobStats();

            return response()->json([
                'status' => 'success',
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting job stats', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get job stats'
            ], 500);
        }
    }

    /**
     * Rerun a job (restart failed/stopped jobs)
     */
    public function rerunJob(string $jobId): JsonResponse
    {
        try {
            $success = $this->jobService->rerunJob($jobId);
            
            if ($success) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Job queued for rerun successfully'
                ]);
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Job not found or cannot be rerun'
                ], 404);
            }
        } catch (\Exception $e) {
            Log::error('Error rerunning job', [
                'job_id' => $jobId,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to rerun job'
            ], 500);
        }
    }

    /**
     * Stop a running job
     */
    public function stopJob(string $jobId): JsonResponse
    {
        try {
            $success = $this->jobService->stopJob($jobId);
            
            if ($success) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Job stopped successfully'
                ]);
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Job not found or cannot be stopped'
                ], 404);
            }
        } catch (\Exception $e) {
            Log::error('Error stopping job', [
                'job_id' => $jobId,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to stop job'
            ], 500);
        }
    }
}
