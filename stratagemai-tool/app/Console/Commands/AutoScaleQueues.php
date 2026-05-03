<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\QueueMonitoringService;
use Illuminate\Support\Facades\Log;

class AutoScaleQueues extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'queue:auto-scale {--dry-run : Show what would be done without actually scaling}
                            {--force : Force scaling even if recently scaled}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically scale queue workers based on queue metrics';

    /**
     * Queue monitoring service
     */
    private QueueMonitoringService $queueService;

    /**
     * Create a new command instance.
     */
    public function __construct(QueueMonitoringService $queueService)
    {
        parent::__construct();
        $this->queueService = $queueService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');
        $force = $this->option('force');

        $this->info('Queue Auto-Scaling System');
        $this->line('');

        // Monitor queue health
        $this->info('Monitoring queue health...');
        $alerts = $this->queueService->monitorQueueHealth();
        
        if (!empty($alerts)) {
            $this->warn('Queue health alerts:');
            foreach ($alerts as $alert) {
                $this->line("  - {$alert['message']}");
            }
            $this->line('');
        } else {
            $this->info('All queues are healthy.');
        }

        // Get current metrics
        $metrics = $this->queueService->getQueueMetrics();
        $this->displayQueueMetrics($metrics);

        // Get scaling recommendations
        $recommendations = $this->queueService->getScalingRecommendations();
        
        if (empty($recommendations)) {
            $this->info('No scaling recommendations at this time.');
            return;
        }

        $this->info('Scaling recommendations:');
        $this->displayScalingRecommendations($recommendations);

        if ($dryRun) {
            $this->info('Dry run mode - no actual scaling performed.');
            return;
        }

        // Perform auto-scaling
        $this->info('Performing auto-scaling...');
        $scalingActions = $this->queueService->autoScale();

        if (empty($scalingActions)) {
            $this->info('No scaling actions taken.');
            return;
        }

        $this->info('Scaling actions performed:');
        foreach ($scalingActions as $action) {
            if ($action['action'] === 'scaled') {
                $this->info("  ✓ {$action['queue']}: {$action['from']} → {$action['to']} workers ({$action['reason']})");
            } else {
                $this->error("  ✗ {$action['queue']}: Failed to scale - {$action['error']}");
            }
        }

        // Log scaling actions
        Log::info('Queue auto-scaling completed', [
            'recommendations' => count($recommendations),
            'actions' => count($scalingActions),
            'successful' => count(array_filter($scalingActions, fn($a) => $a['action'] === 'scaled')),
            'failed' => count(array_filter($scalingActions, fn($a) => $a['action'] === 'failed')),
        ]);
    }

    /**
     * Display queue metrics in a table
     */
    private function displayQueueMetrics(array $metrics): void
    {
        $headers = ['Queue', 'Pending', 'Failed', 'Completed Today', 'Error Rate', 'Health'];
        $rows = [];

        foreach ($metrics as $queue => $data) {
            $rows[] = [
                $queue,
                $data['pending'],
                $data['failed'],
                $data['completed_today'],
                number_format($data['error_rate'], 2) . '%',
                $this->formatHealthStatus($data['health_status']),
            ];
        }

        $this->table($headers, $rows);
        $this->line('');
    }

    /**
     * Display scaling recommendations
     */
    private function displayScalingRecommendations(array $recommendations): void
    {
        $headers = ['Queue', 'Current Workers', 'Recommended', 'Pending Jobs', 'Reason'];
        $rows = [];

        foreach ($recommendations as $rec) {
            $rows[] = [
                $rec['queue'],
                $rec['current_workers'],
                $rec['recommended_workers'],
                $rec['pending_jobs'],
                $rec['reason'],
            ];
        }

        $this->table($headers, $rows);
        $this->line('');
    }

    /**
     * Format health status with colors
     */
    private function formatHealthStatus(string $status): string
    {
        return match ($status) {
            'healthy' => '<fg=green>Healthy</fg=green>',
            'warning' => '<fg=yellow>Warning</fg=yellow>',
            'critical' => '<fg=red>Critical</fg=red>',
            default => $status,
        };
    }
}
