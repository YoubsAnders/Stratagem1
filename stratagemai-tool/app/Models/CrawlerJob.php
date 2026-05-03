<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class CrawlerJob extends Model
{
    protected $table = 'crawler_jobs';
    protected $primaryKey = 'job_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'job_id',
        'status',
        'keywords',
        'competitors',
        'progress',
        'created_at',
        'started_at',
        'completed_at',
        'error_message',
        'retry_count',
        'metadata',
    ];

    protected $casts = [
        'keywords' => 'array',
        'competitors' => 'array',
        'progress' => 'array',
        'metadata' => 'array',
        'created_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected $dates = [
        'created_at',
        'started_at',
        'completed_at',
    ];

    /**
     * Scope for active jobs
     */
    public function scopeActive($query)
    {
        return $query->whereIn('status', ['pending', 'running']);
    }

    /**
     * Scope for completed jobs
     */
    public function scopeCompleted($query)
    {
        return $query->whereIn('status', ['completed', 'failed', 'cancelled']);
    }

    /**
     * Scope for recent jobs
     */
    public function scopeRecent($query, $days = 7)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    /**
     * Get the duration of the job
     */
    public function getDurationAttribute()
    {
        if (!$this->started_at) {
            return null;
        }

        $end = $this->completed_at ?? now();
        return $this->started_at->diffInSeconds($end);
    }

    /**
     * Get the duration in human readable format
     */
    public function getDurationHumanAttribute()
    {
        $duration = $this->duration;
        if (!$duration) {
            return null;
        }

        if ($duration < 60) {
            return "{$duration}s";
        } elseif ($duration < 3600) {
            $minutes = floor($duration / 60);
            $seconds = $duration % 60;
            return "{$minutes}m {$seconds}s";
        } else {
            $hours = floor($duration / 3600);
            $minutes = floor(($duration % 3600) / 60);
            return "{$hours}h {$minutes}m";
        }
    }

    /**
     * Check if job is active
     */
    public function isActive()
    {
        return in_array($this->status, ['pending', 'running']);
    }

    /**
     * Check if job is completed
     */
    public function isCompleted()
    {
        return in_array($this->status, ['completed', 'failed', 'cancelled']);
    }

    /**
     * Update job progress
     */
    public function updateProgress(array $progress)
    {
        $currentProgress = $this->progress ?? [];
        $currentProgress = array_merge($currentProgress, $progress);
        
        // Calculate percentage if not provided
        if (!isset($currentProgress['percentage'])) {
            $totalItems = count($this->keywords ?? []) + count($this->competitors ?? []);
            $processedItems = ($currentProgress['keywords_processed'] ?? 0) + ($currentProgress['competitors_processed'] ?? 0);
            $currentProgress['percentage'] = $totalItems > 0 ? round(($processedItems / $totalItems) * 100) : 0;
        }

        $this->update(['progress' => $currentProgress]);
    }

    /**
     * Mark job as started
     */
    public function markAsStarted()
    {
        $this->update([
            'status' => 'running',
            'started_at' => now(),
        ]);
    }

    /**
     * Mark job as completed
     */
    public function markAsCompleted()
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    /**
     * Mark job as failed
     */
    public function markAsFailed(string $errorMessage = null)
    {
        $this->update([
            'status' => 'failed',
            'completed_at' => now(),
            'error_message' => $errorMessage,
        ]);
    }

    /**
     * Mark job as cancelled
     */
    public function markAsCancelled()
    {
        $this->update([
            'status' => 'cancelled',
            'completed_at' => now(),
        ]);
    }
}