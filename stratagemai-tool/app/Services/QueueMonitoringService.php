<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class QueueMonitoringService
{
    /**
     * Queue thresholds for scaling decisions
     */
    private const QUEUE_THRESHOLDS = [
        'high' => ['scale_up' => 10, 'scale_down' => 2],
        'ai-processing' => ['scale_up' => 50, 'scale_down' => 10],
        'default' => ['scale_up' => 100, 'scale_down' => 20],
        'notifications' => ['scale_up' => 20, 'scale_down' => 5],
    ];

    /**
     * Get comprehensive queue metrics
     */
    public function getQueueMetrics(): array
    {
        $metrics = [];
        
        foreach (array_keys(self::QUEUE_THRESHOLDS) as $queue) {
            $metrics[$queue] = [
                'pending' => Queue::size($queue),
                'failed' => $this->getFailedJobsCount($queue),
                'processing' => $this->getProcessingJobsCount($queue),
                'completed_today' => $this->getCompletedJobsToday($queue),
                'avg_processing_time' => $this->getAverageProcessingTime($queue),
                'error_rate' => $this->getErrorRate($queue),
                'last_processed' => $this->getLastProcessedTime($queue),
                'health_status' => $this->getQueueHealthStatus($queue),
            ];
        }
        
        return $metrics;
    }

    /**
     * Monitor queue health and trigger alerts if needed
     */
    public function monitorQueueHealth(): array
    {
        $metrics = $this->getQueueMetrics();
        $alerts = [];
        
        foreach ($metrics as $queue => $data) {
            // Check for high queue backlog
            if ($data['pending'] > self::QUEUE_THRESHOLDS[$queue]['scale_up']) {
                $alerts[] = [
                    'type' => 'high_backlog',
                    'queue' => $queue,
                    'current' => $data['pending'],
                    'threshold' => self::QUEUE_THRESHOLDS[$queue]['scale_up'],
                    'message' => "Queue '{$queue}' has {$data['pending']} pending jobs (threshold: {$data['threshold']})"
                ];
            }
            
            // Check for high error rate
            if ($data['error_rate'] > 0.1) { // 10% error rate
                $alerts[] = [
                    'type' => 'high_error_rate',
                    'queue' => $queue,
                    'error_rate' => $data['error_rate'],
                    'message' => "Queue '{$queue}' has high error rate: {$data['error_rate']}%"
                ];
            }
            
            // Check for stalled processing
            if ($data['last_processed'] && $data['last_processed'] < now()->subMinutes(30)) {
                $alerts[] = [
                    'type' => 'stalled_processing',
                    'queue' => $queue,
                    'last_processed' => $data['last_processed'],
                    'message' => "Queue '{$queue}' hasn't processed jobs in 30+ minutes"
                ];
            }
        }
        
        if (!empty($alerts)) {
            $this->logAlerts($alerts);
        }
        
        return $alerts;
    }

    /**
     * Get scaling recommendations based on queue metrics
     */
    public function getScalingRecommendations(): array
    {
        $metrics = $this->getQueueMetrics();
        $recommendations = [];
        
        foreach ($metrics as $queue => $data) {
            $currentWorkers = $this->getCurrentWorkerCount($queue);
            $recommendedWorkers = $this->calculateOptimalWorkers($queue, $data);
            
            if ($recommendedWorkers !== $currentWorkers) {
                $recommendations[] = [
                    'queue' => $queue,
                    'current_workers' => $currentWorkers,
                    'recommended_workers' => $recommendedWorkers,
                    'reason' => $this->getScalingReason($queue, $data, $currentWorkers, $recommendedWorkers),
                    'pending_jobs' => $data['pending'],
                    'processing_time' => $data['avg_processing_time'],
                ];
            }
        }
        
        return $recommendations;
    }

    /**
     * Auto-scale workers based on queue metrics
     */
    public function autoScale(): array
    {
        $recommendations = $this->getScalingRecommendations();
        $scalingActions = [];
        
        foreach ($recommendations as $rec) {
            if ($this->shouldAutoScale($rec)) {
                try {
                    $this->scaleWorkers($rec['queue'], $rec['recommended_workers']);
                    $scalingActions[] = [
                        'queue' => $rec['queue'],
                        'action' => 'scaled',
                        'from' => $rec['current_workers'],
                        'to' => $rec['recommended_workers'],
                        'reason' => $rec['reason']
                    ];
                } catch (\Exception $e) {
                    Log::error("Failed to auto-scale queue {$rec['queue']}: " . $e->getMessage());
                    $scalingActions[] = [
                        'queue' => $rec['queue'],
                        'action' => 'failed',
                        'error' => $e->getMessage()
                    ];
                }
            }
        }
        
        return $scalingActions;
    }

    /**
     * Get failed jobs count for a queue
     */
    private function getFailedJobsCount(string $queue): int
    {
        return DB::table('failed_jobs')
            ->where('queue', $queue)
            ->count();
    }

    /**
     * Get processing jobs count (approximate)
     */
    private function getProcessingJobsCount(string $queue): int
    {
        // This is a simplified implementation
        // In production, you might want to track this more accurately
        return 0;
    }

    /**
     * Get completed jobs count for today
     */
    private function getCompletedJobsToday(string $queue): int
    {
        return DB::table('jobs')
            ->where('queue', $queue)
            ->whereRaw("to_timestamp(created_at)::date = ?", [today()->toDateString()])
            ->count();
    }

    /**
     * Get average processing time for a queue
     */
    private function getAverageProcessingTime(string $queue): float
    {
        // This would require job timing tracking
        // Placeholder implementation
        return 0.0;
    }

    /**
     * Get error rate for a queue
     */
    private function getErrorRate(string $queue): float
    {
        $total = $this->getCompletedJobsToday($queue);
        $failed = $this->getFailedJobsCount($queue);
        
        if ($total === 0) {
            return 0.0;
        }
        
        return ($failed / ($total + $failed)) * 100;
    }

    /**
     * Get last processed time for a queue
     */
    private function getLastProcessedTime(string $queue): ?\Carbon\Carbon
    {
        $lastJob = DB::table('jobs')
            ->where('queue', $queue)
            ->orderBy('created_at', 'desc')
            ->first();
            
        return $lastJob ? \Carbon\Carbon::parse($lastJob->created_at) : null;
    }

    /**
     * Get queue health status
     */
    private function getQueueHealthStatus(string $queue): string
    {
        $pending = Queue::size($queue);
        $errorRate = $this->getErrorRate($queue);
        $lastProcessed = $this->getLastProcessedTime($queue);
        
        if ($errorRate > 0.2) {
            return 'critical';
        }
        
        if ($pending > self::QUEUE_THRESHOLDS[$queue]['scale_up'] * 2) {
            return 'warning';
        }
        
        if ($lastProcessed && $lastProcessed < now()->subHours(1)) {
            return 'warning';
        }
        
        return 'healthy';
    }

    /**
     * Get current worker count for a queue
     */
    private function getCurrentWorkerCount(string $queue): int
    {
        // This is a simplified implementation
        // In production, you'd track this more accurately
        return 1;
    }

    /**
     * Calculate optimal number of workers for a queue
     */
    private function calculateOptimalWorkers(string $queue, array $metrics): int
    {
        $pending = $metrics['pending'];
        $thresholds = self::QUEUE_THRESHOLDS[$queue];
        
        if ($pending > $thresholds['scale_up']) {
            return min(5, ceil($pending / $thresholds['scale_up']));
        }
        
        if ($pending < $thresholds['scale_down']) {
            return max(1, floor($pending / $thresholds['scale_down']));
        }
        
        return $this->getCurrentWorkerCount($queue);
    }

    /**
     * Get scaling reason
     */
    private function getScalingReason(string $queue, array $metrics, int $current, int $recommended): string
    {
        if ($recommended > $current) {
            return "High queue backlog: {$metrics['pending']} pending jobs";
        }
        
        if ($recommended < $current) {
            return "Low queue utilization: {$metrics['pending']} pending jobs";
        }
        
        return "Optimal worker count";
    }

    /**
     * Determine if auto-scaling should be performed
     */
    private function shouldAutoScale(array $recommendation): bool
    {
        // Add logic to prevent too frequent scaling
        $lastScaling = cache()->get("last_scaling_{$recommendation['queue']}");
        
        if ($lastScaling && $lastScaling > now()->subMinutes(5)) {
            return false;
        }
        
        return true;
    }

    /**
     * Scale workers for a specific queue
     */
    public function scaleWorkers(string $queue, int $workers): void
    {
        $serviceMap = [
            'high' => 'queue-worker-high',
            'ai-processing' => 'queue-worker-ai',
            'default' => 'queue-worker-default',
            'notifications' => 'queue-worker-notifications',
        ];
        
        $service = $serviceMap[$queue] ?? null;
        
        if (!$service) {
            throw new \Exception("Unknown queue: {$queue}");
        }
        
        $command = "docker compose up -d --scale {$service}={$workers} {$service}";
        $output = shell_exec($command);
        
        cache()->put("last_scaling_{$queue}", now(), now()->addMinutes(5));
        
        Log::info("Scaled queue workers", [
            'queue' => $queue,
            'service' => $service,
            'workers' => $workers,
            'command' => $command,
            'output' => $output
        ]);
    }

    /**
     * Log alerts
     */
    private function logAlerts(array $alerts): void
    {
        foreach ($alerts as $alert) {
            Log::warning("Queue Alert: {$alert['message']}", $alert);
        }
    }
}
