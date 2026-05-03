<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Queue;

class QueueManager extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'queue:manage {action : The action to perform (status|clear|scale|stats)}
                            {--queue=* : Specific queue names to target}
                            {--workers=1 : Number of workers to scale to}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Manage and monitor queue workers';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $action = $this->argument('action');
        $queues = $this->option('queue') ?: ['high', 'ai-processing', 'default', 'notifications'];
        $workers = $this->option('workers');

        switch ($action) {
            case 'status':
                $this->showQueueStatus($queues);
                break;
            case 'clear':
                $this->clearQueues($queues);
                break;
            case 'scale':
                $this->scaleWorkers($workers);
                break;
            case 'stats':
                $this->showQueueStats($queues);
                break;
            default:
                $this->error('Invalid action. Use: status, clear, scale, or stats');
        }
    }

    /**
     * Show current queue status
     */
    private function showQueueStatus($queues)
    {
        $this->info('Queue Status:');
        $this->line('');

        foreach ($queues as $queue) {
            $size = Queue::size($queue);
            $this->line("Queue: {$queue}");
            $this->line("  Pending Jobs: {$size}");
            
            // Get failed jobs count
            $failedJobs = \DB::table('failed_jobs')
                ->where('queue', $queue)
                ->count();
            $this->line("  Failed Jobs: {$failedJobs}");
            $this->line('');
        }
    }

    /**
     * Clear specified queues
     */
    private function clearQueues($queues)
    {
        $this->info('Clearing queues...');
        
        foreach ($queues as $queue) {
            $size = Queue::size($queue);
            if ($size > 0) {
                if ($this->confirm("Clear {$size} jobs from queue '{$queue}'?")) {
                    // Clear the queue
                    Redis::del("queues:{$queue}");
                    $this->info("Cleared queue: {$queue}");
                }
            } else {
                $this->line("Queue '{$queue}' is already empty");
            }
        }
    }

    /**
     * Scale workers (Docker Compose scaling)
     */
    private function scaleWorkers($workers)
    {
        $this->info("Scaling queue workers to {$workers} instances...");
        
        $services = [
            'queue-worker-high',
            'queue-worker-ai', 
            'queue-worker-default',
            'queue-worker-notifications'
        ];

        foreach ($services as $service) {
            $command = "docker compose up -d --scale {$service}={$workers} {$service}";
            $this->line("Running: {$command}");
            
            $output = shell_exec($command);
            if ($output) {
                $this->line($output);
            }
        }
        
        $this->info('Worker scaling completed!');
    }

    /**
     * Show detailed queue statistics
     */
    private function showQueueStats($queues)
    {
        $this->info('Queue Statistics:');
        $this->line('');

        $headers = ['Queue', 'Pending', 'Processing', 'Failed', 'Completed Today'];
        $rows = [];

        foreach ($queues as $queue) {
            $pending = Queue::size($queue);
            $processing = $this->getProcessingJobs($queue);
            $failed = \DB::table('failed_jobs')->where('queue', $queue)->count();
            $completedToday = \DB::table('jobs')
                ->where('queue', $queue)
                ->whereDate('created_at', today())
                ->count();

            $rows[] = [
                $queue,
                $pending,
                $processing,
                $failed,
                $completedToday
            ];
        }

        $this->table($headers, $rows);
        
        // Memory usage
        $this->line('');
        $this->info('System Resources:');
        $memoryUsage = memory_get_usage(true);
        $memoryLimit = ini_get('memory_limit');
        $this->line("Memory Usage: " . $this->formatBytes($memoryUsage) . " / {$memoryLimit}");
        
        // Redis info
        if (config('queue.default') === 'redis') {
            $redisInfo = Redis::info();
            $this->line("Redis Memory: " . $this->formatBytes($redisInfo['used_memory'] ?? 0));
            $this->line("Redis Connections: " . ($redisInfo['connected_clients'] ?? 0));
        }
    }

    /**
     * Get number of jobs currently being processed
     */
    private function getProcessingJobs($queue)
    {
        // This is an approximation - actual implementation depends on your queue driver
        return 0; // Placeholder
    }

    /**
     * Format bytes into human readable format
     */
    private function formatBytes($bytes)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= pow(1024, $pow);
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
}
