<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use App\Services\CrawlJobService;

class CrawlerApiCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'crawler:api 
                            {action : Action to perform (start|stop|restart|status|monitor)}
                            {--background : Run in background (for monitor action)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Manage the crawler API service';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $action = $this->argument('action');
        $background = $this->option('background');
        
        $scriptPath = base_path('scripts/start_crawler_api.sh');
        
        if (!file_exists($scriptPath)) {
            $this->error('Crawler API script not found: ' . $scriptPath);
            return 1;
        }
        
        switch ($action) {
            case 'start':
                return $this->startService($scriptPath);
                
            case 'stop':
                return $this->stopService($scriptPath);
                
            case 'restart':
                return $this->restartService($scriptPath);
                
            case 'status':
                return $this->checkStatus($scriptPath);
                
            case 'monitor':
                return $this->monitorService($scriptPath, $background);
                
            default:
                $this->error('Invalid action. Available actions: start, stop, restart, status, monitor');
                return 1;
        }
    }
    
    private function startService(string $scriptPath): int
    {
        $this->info('Starting crawler API service...');
        
        $result = Process::run("bash {$scriptPath} start");
        
        if ($result->successful()) {
            $this->info('✅ Crawler API service started successfully!');
            $this->line('Service URL: http://localhost:5002');
            $this->line('Health Check: http://localhost:5002/api/crawl-health');
            
            // Verify the service is working
            sleep(3);
            if ($this->verifyServiceHealth()) {
                $this->info('✅ Service health check passed');
                return 0;
            } else {
                $this->warn('⚠️  Service started but health check failed');
                return 1;
            }
        } else {
            $this->error('❌ Failed to start crawler API service');
            $this->error($result->errorOutput());
            return 1;
        }
    }
    
    private function stopService(string $scriptPath): int
    {
        $this->info('Stopping crawler API service...');
        
        $result = Process::run("bash {$scriptPath} stop");
        
        if ($result->successful()) {
            $this->info('✅ Crawler API service stopped successfully!');
            return 0;
        } else {
            $this->error('❌ Failed to stop crawler API service');
            $this->error($result->errorOutput());
            return 1;
        }
    }
    
    private function restartService(string $scriptPath): int
    {
        $this->info('Restarting crawler API service...');
        
        $result = Process::run("bash {$scriptPath} restart");
        
        if ($result->successful()) {
            $this->info('✅ Crawler API service restarted successfully!');
            
            // Verify the service is working
            sleep(3);
            if ($this->verifyServiceHealth()) {
                $this->info('✅ Service health check passed');
                return 0;
            } else {
                $this->warn('⚠️  Service restarted but health check failed');
                return 1;
            }
        } else {
            $this->error('❌ Failed to restart crawler API service');
            $this->error($result->errorOutput());
            return 1;
        }
    }
    
    private function checkStatus(string $scriptPath): int
    {
        $this->info('Checking crawler API service status...');
        
        $result = Process::run("bash {$scriptPath} status");
        
        if ($result->successful()) {
            $this->info('✅ Crawler API service is running and healthy');
            
            // Additional health check
            if ($this->verifyServiceHealth()) {
                $this->info('✅ Service health check passed');
                $this->line('Service URL: http://localhost:5002');
                $this->line('Health Check: http://localhost:5002/api/crawl-health');
            } else {
                $this->warn('⚠️  Service is running but health check failed');
            }
            
            return 0;
        } else {
            $this->error('❌ Crawler API service is not running');
            $this->error($result->errorOutput());
            return 1;
        }
    }
    
    private function monitorService(string $scriptPath, bool $background): int
    {
        $this->info('Starting crawler API service with monitoring...');
        
        if ($background) {
            $this->info('Running in background...');
            $result = Process::start("bash {$scriptPath} monitor");
            
            $this->info('✅ Monitoring started in background');
            $this->line('Use "php artisan crawler:api status" to check service status');
            $this->line('Use "php artisan crawler:api stop" to stop the service');
            
            return 0;
        } else {
            $this->info('Starting monitoring (press Ctrl+C to stop)...');
            $result = Process::run("bash {$scriptPath} monitor");
            
            if ($result->successful()) {
                $this->info('✅ Monitoring completed');
                return 0;
            } else {
                $this->error('❌ Monitoring failed');
                $this->error($result->errorOutput());
                return 1;
            }
        }
    }
    
    private function verifyServiceHealth(): bool
    {
        try {
            $crawlService = new CrawlJobService();
            return $crawlService->isHealthy();
        } catch (\Exception $e) {
            $this->warn('Health check failed: ' . $e->getMessage());
            return false;
        }
    }
}