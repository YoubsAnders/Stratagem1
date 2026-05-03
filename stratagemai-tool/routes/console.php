<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

use App\Services\QueueMonitoringService;
use App\Console\Commands\ScheduleCrawls;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule captured data statistics updates every 30 minutes
Schedule::command('captured-data:update-stats')
    ->everyThirtyMinutes()
    ->withoutOverlapping()
    ->runInBackground();

// Queue Management Commands
Artisan::command('queue:health', function () {
    $service = app(QueueMonitoringService::class);
    $metrics = $service->getQueueMetrics();
    
    $this->info('Queue Health Status:');
    $this->newLine();
    
    $headers = ['Queue', 'Pending', 'Failed', 'Completed Today', 'Error Rate', 'Health'];
    $rows = [];
    
    foreach ($metrics as $queue => $data) {
        $rows[] = [
            $queue,
            $data['pending'],
            $data['failed'],
            $data['completed_today'],
            number_format($data['error_rate'], 2) . '%',
            $data['health_status'],
        ];
    }
    
    $this->table($headers, $rows);
    
    // Show alerts
    $alerts = $service->monitorQueueHealth();
    if (!empty($alerts)) {
        $this->warn('Active Alerts:');
        foreach ($alerts as $alert) {
            $this->line("  - {$alert['message']}");
        }
    }
    
})->purpose('Show queue health status and metrics');

Artisan::command('queue:scale {queue} {workers}', function (string $queue, int $workers) {
    $service = app(QueueMonitoringService::class);
    
    $this->info("Scaling queue '{$queue}' to {$workers} workers...");
    
    try {
        $service->scaleWorkers($queue, $workers);
        $this->info('✓ Queue scaled successfully!');
    } catch (Exception $e) {
        $this->error('✗ Failed to scale queue: ' . $e->getMessage());
    }
})->purpose('Scale a specific queue to the specified number of workers');

Artisan::command('queue:auto-scale {--dry-run : Show what would be done without actually scaling}', function () {
    $service = app(QueueMonitoringService::class);
    $dryRun = $this->option('dry-run');
    
    $this->info('Queue Auto-Scaling System');
    $this->newLine();
    
    // Monitor queue health
    $this->info('Monitoring queue health...');
    $alerts = $service->monitorQueueHealth();
    
    if (!empty($alerts)) {
        $this->warn('Queue health alerts:');
        foreach ($alerts as $alert) {
            $this->line("  - {$alert['message']}");
        }
        $this->newLine();
    } else {
        $this->info('All queues are healthy.');
    }
    
    // Get current metrics
    $metrics = $service->getQueueMetrics();
    
    // Display queue metrics
    $headers = ['Queue', 'Pending', 'Failed', 'Completed Today', 'Error Rate', 'Health'];
    $rows = [];
    
    foreach ($metrics as $queue => $data) {
        $rows[] = [
            $queue,
            $data['pending'],
            $data['failed'],
            $data['completed_today'],
            number_format($data['error_rate'], 2) . '%',
            $data['health_status'],
        ];
    }
    
    $this->table($headers, $rows);
    $this->newLine();
    
    // Get scaling recommendations
    $recommendations = $service->getScalingRecommendations();
    
    if (empty($recommendations)) {
        $this->info('No scaling recommendations at this time.');
        return;
    }
    
    $this->info('Scaling recommendations:');
    
    // Display scaling recommendations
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
    $this->newLine();
    
    if ($dryRun) {
        $this->info('Dry run mode - no actual scaling performed.');
        return;
    }
    
    // Perform auto-scaling
    $this->info('Performing auto-scaling...');
    $scalingActions = $service->autoScale();
    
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
    
})->purpose('Automatically scale queue workers based on queue metrics');

// Schedule the auto-scaling to run every 5 minutes
Schedule::command('queue:auto-scale')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/queue-autoscale.log'));

// Schedule queue health monitoring every minute
Schedule::command('queue:health')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/queue-health.log'));

// Schedule crawl scheduling command to run every hour
Schedule::command('crawl:schedule')
    ->hourly()
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/crawl-schedule.log'));

// Schedule crawl status reset command to run every 5 minutes
Schedule::command('crawler:reset-status')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/crawl-status-reset.log'));

// Hourly aggregates at :05 past the hour
Schedule::command('aggregates:generate hourly')
    ->hourlyAt(5)
    ->withoutOverlapping()
    ->runInBackground();

// Daily aggregates at 23:50
Schedule::command('aggregates:generate daily')
    ->dailyAt('23:50')
    ->withoutOverlapping()
    ->runInBackground();

// Weekly aggregates on Sunday at 23:45
Schedule::command('aggregates:generate weekly')
    ->weeklyOn(0, '23:45')
    ->withoutOverlapping()
    ->runInBackground();

// Process alerts every 5 minutes
Schedule::command('alerts:process')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->runInBackground();

// Check source reachability every 10 minutes
Schedule::job(new \App\Jobs\CheckSourceReachabilityJob())
    ->everyTenMinutes()
    ->withoutOverlapping()
    ->onOneServer()
    ->appendOutputTo(storage_path('logs/source-reachability.log'));


// Daily cleanup (async by default)
Schedule::command('records:cleanup')
    ->dailyAt('02:00')
    ->onOneServer()
    ->before(function () {
        Log::info('Starting scheduled records cleanup');
    })
    ->after(function () {
        Log::info('Completed scheduled records cleanup');
    });

// Emergency sync cleanup (if queue fails)
Schedule::command('records:cleanup --sync --chunk-size=500 --sleep=2')
    ->weekly()
    ->onOneServer()
    ->when(function () {
        // Only run if queue has failures
        return DB::table('failed_jobs')
            ->where('queue', 'data-cleanup')
            ->where('failed_at', '>', now()->subDay())
            ->exists();
    });

// Schedule the stats population command to run daily at 1:30 AM
// Schedule::command('dashboard:populate-stats')
//     ->dailyAt('01:30')
//     ->withoutOverlapping() // Prevents multiple instances
//     ->runInBackground(); // Allows other scheduled tasks to run

// Optional: Schedule for specific hours if data arrives throughout the day
Schedule::command('dashboard:populate-stats')->hourlyAt(15); // Run 15 minutes past every hour

// Schedule cache lock cleanup to run every hour
Schedule::command('cache:cleanup-locks --force')
    ->hourly()
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/cache-cleanup.log'));

// Emergency cache lock cleanup command (can be run manually)
Artisan::command('cache:emergency-cleanup', function () {
    try {
        $this->info('Starting emergency cache lock cleanup...');
        Log::info('Emergency cache lock cleanup started');
        
        // Get current timestamp
        $currentTime = time();
        
        // Count all locks
        $totalLocks = DB::table('cache_locks')->count();
        $this->info("Total cache locks: {$totalLocks}");
        
        // Count expired locks
        $expiredCount = DB::table('cache_locks')
            ->where('expiration', '<', $currentTime)
            ->count();
        
        if ($expiredCount === 0) {
            $this->info('No expired cache locks found.');
            return 0;
        }
        
        $this->warn("Found {$expiredCount} expired cache locks out of {$totalLocks} total.");
        
        // Force delete all expired locks
        $deletedCount = DB::table('cache_locks')
            ->where('expiration', '<', $currentTime)
            ->delete();
        
        $this->info("✓ Emergency cleanup completed: {$deletedCount} expired locks removed.");
        Log::info("Emergency cache lock cleanup: Removed {$deletedCount} expired locks");
        
        return 0;
        
    } catch (Exception $e) {
        $errorMessage = 'Emergency cache lock cleanup failed: ' . $e->getMessage();
        $this->error($errorMessage);
        Log::error($errorMessage);
        return 1;
    }
})->purpose('Emergency cleanup of expired cache locks (force delete all expired)');