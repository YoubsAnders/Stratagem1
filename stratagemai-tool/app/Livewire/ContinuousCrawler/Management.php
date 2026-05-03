<?php

namespace App\Livewire\ContinuousCrawler;

use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use Carbon\Carbon;
use App\Models\ContinuousCrawlerConfig;
use App\Models\ContinuousCrawlerExecution;
use App\Models\CrawlerNotification;
use App\Models\Keyword;
use App\Models\Competitor;
use App\Models\CrawlerStat;

class Management extends Component
{
    use WithPagination;

    public $paginationTheme = 'bootstrap';
    public $activeTab = 'overview';
    public $serviceStatus = 'unknown';
    public $serviceHealth = [];
    public $systemStats = [];
    public $recentExecutions = [];
    public $unreadNotifications = 0;
    public $isLoading = false;
    public $errorMessage = '';
    public $successMessage = '';
    public $apiCheckStartTime = null;
    public $apiStopCheckStartTime = null;
    public $crawlerCheckStartTime = null;
    public $crawlerStopCheckStartTime = null;
    
    // Crawler statistics properties
    public $crawlerStats = [];
    public $crawlerPerformance = [];
    public $recentActivity = [];
    public $enhancedStats = [];

    protected $listeners = ['refreshData', 'serviceStatusChanged', 'loadCrawlerStats'];

    public function mount()
    {
        // Load non-API dependent data immediately
        $this->loadServiceStatus();
        $this->loadSystemStats();
        $this->loadRecentExecutions();
        $this->loadNotifications();
        
        // Set default crawler stats to show UI immediately
        $this->setDefaultCrawlerStats();
        
        // Load API-dependent data in background
        $this->loadCrawlerStatsAsync();
    }

    public function loadServiceStatus()
    {
        try {
            $this->isLoading = true;
            
            // Check both services separately
            $apiRunning = $this->isApiServiceRunning();
            $serviceRunning = $this->isServiceRunning();
            
            if ($apiRunning && $serviceRunning) {
                $this->serviceStatus = 'running';
                $this->serviceHealth = [
                    'status' => 'healthy',
                    'api_service' => 'running',
                    'crawler_service' => 'running',
                    'active_processes' => $this->getActiveProcesses(),
                    'timestamp' => now()->toISOString()
                ];
            } elseif ($apiRunning || $serviceRunning) {
                $this->serviceStatus = 'partial';
                $this->serviceHealth = [
                    'status' => 'partial',
                    'api_service' => $apiRunning ? 'running' : 'stopped',
                    'crawler_service' => $serviceRunning ? 'running' : 'stopped',
                    'active_processes' => $this->getActiveProcesses(),
                    'timestamp' => now()->toISOString()
                ];
            } else {
                $this->serviceStatus = 'stopped';
                $this->serviceHealth = [
                    'status' => 'stopped',
                    'api_service' => 'stopped',
                    'crawler_service' => 'stopped',
                    'active_processes' => [],
                    'timestamp' => now()->toISOString()
                ];
            }
        } catch (\Exception $e) {
            $this->serviceStatus = 'stopped';
            $this->serviceHealth = [];
            Log::warning('Error checking service status: ' . $e->getMessage());
        } finally {
            $this->isLoading = false;
        }
    }

    public function loadSystemStats()
    {
        try {
            // Get system resource usage
            $this->systemStats = [
                'memory_usage' => $this->getMemoryUsage(),
                'cpu_usage' => $this->getCpuUsage(),
                'disk_usage' => $this->getDiskUsage(),
                'active_processes' => $this->getActiveProcesses()
            ];
        } catch (\Exception $e) {
            Log::error('Error loading system stats: ' . $e->getMessage());
            $this->systemStats = [];
        }
    }

    public function loadRecentExecutions()
    {
        try {
            $this->recentExecutions = ContinuousCrawlerExecution::orderBy('started_at', 'desc')
                ->limit(5)
                ->get();
        } catch (\Exception $e) {
            Log::error('Error loading recent executions: ' . $e->getMessage());
            $this->recentExecutions = [];
        }
    }

    public function loadNotifications()
    {
        try {
            $this->unreadNotifications = CrawlerNotification::where('is_read', false)->count();
        } catch (\Exception $e) {
            Log::error('Error loading notifications: ' . $e->getMessage());
            $this->unreadNotifications = 0;
        }
    }

    public function startCrawlerApi()
    {
        try {
            $this->isLoading = true;
            $this->errorMessage = '';
            $this->successMessage = 'Starting API service...';

            // Set check start time for timeout protection
            $this->apiCheckStartTime = time();
            
            // Dispatch event to start the service and check status
            $this->dispatch('startApiServiceCheck');
            
        } catch (\Exception $e) {
            $this->errorMessage = 'Error starting API service: ' . $e->getMessage();
            Log::error('Error starting crawler API service', ['error' => $e->getMessage()]);
            $this->isLoading = false;
        }
    }

    public function checkApiServiceStatus()
    {
        try {
            $isRunning = $this->isApiServiceRunning();
            
            if ($isRunning) {
                $this->loadServiceStatus();
                $this->successMessage = 'Crawler API service started successfully!';
                $this->isLoading = false;
                
                // Dispatch success event for toast notification
                $this->dispatch('apiServiceStarted');
            } else {
                // Check if we've been checking for too long (10 seconds max)
                if (!isset($this->apiCheckStartTime)) {
                    $this->apiCheckStartTime = time();
                }
                
                if (time() - $this->apiCheckStartTime > 10) {
                    // Timeout - stop checking
                    $this->isLoading = false;
                    $this->errorMessage = 'API service failed to start within 10 seconds.';
                    $this->dispatch('apiServiceStartTimeout');
                } else {
                    // Keep checking - dispatch another check in 1 second
                    $this->dispatch('startApiServiceCheck');
                }
            }
        } catch (\Exception $e) {
            $this->errorMessage = 'Error checking API service status: ' . $e->getMessage();
            $this->isLoading = false;
            Log::error('Error checking API service status', ['error' => $e->getMessage()]);
        }
    }

    public function startService()
    {
        try {
            $this->isLoading = true;
            $this->errorMessage = '';
            $this->successMessage = 'Starting crawler service...';

            // Set check start time for timeout protection
            $this->crawlerCheckStartTime = time();
            
            // Dispatch event to start the service and check status
            $this->dispatch('startCrawlerServiceCheck');
        } catch (\Exception $e) {
            $this->errorMessage = 'Error starting service: ' . $e->getMessage();
            session()->flash('error', 'Error starting service: ' . $e->getMessage());
            Log::error('Error starting continuous crawler service: ' . $e->getMessage());
            $this->isLoading = false;
        }
    }

    public function checkCrawlerServiceStatus()
    {
        try {
            $isRunning = $this->isServiceRunning();
            
            if ($isRunning) {
                $this->loadServiceStatus();
                $this->successMessage = 'Continuous crawler service started successfully!';
                $this->isLoading = false;
                
                // Dispatch success event for toast notification
                $this->dispatch('crawlerServiceStarted');
            } else {
                // Check if we've been checking for too long (10 seconds max)
                if (!isset($this->crawlerCheckStartTime)) {
                    $this->crawlerCheckStartTime = time();
                }
                
                if (time() - $this->crawlerCheckStartTime > 10) {
                    // Timeout - stop checking
                    $this->isLoading = false;
                    $this->errorMessage = 'Crawler service failed to start within 10 seconds.';
                    $this->dispatch('crawlerServiceStartTimeout');
                } else {
                    // Keep checking - dispatch another check in 1 second
                    $this->dispatch('startCrawlerServiceCheck');
                }
            }
        } catch (\Exception $e) {
            $this->errorMessage = 'Error checking crawler service status: ' . $e->getMessage();
            $this->isLoading = false;
            Log::error('Error checking crawler service status', ['error' => $e->getMessage()]);
        }
    }

    public function stopCrawlerApi()
    {
        try {
            $this->isLoading = true;
            $this->errorMessage = '';
            $this->successMessage = '';

            // Check if the API service is actually running first
            $isRunning = $this->isApiServiceRunning();

            if (!$isRunning) {
                $this->successMessage = 'Crawler API service is not running.';
                $this->loadServiceStatus();
                return;
            }

            // Use refactored service management
            $config = $this->getServiceConfig('api');
            $result = $this->stopServiceHelper($config['launchd_name'], $config['process_name'], $config['display_name']);
            $this->successMessage = $result['message'];

            // Set loading state and dispatch event for background checking
            $this->isLoading = true;
            $this->successMessage = 'Stopping API service...';
            $this->apiStopCheckStartTime = time(); // Reset check start time

            // Dispatch event to check status in background
            $this->dispatch('stopApiServiceCheck');

        } catch (\Exception $e) {
            $this->errorMessage = 'Error stopping API service: ' . $e->getMessage();
            Log::error('Error stopping crawler API service', ['error' => $e->getMessage()]);
            $this->isLoading = false;
        }
    }

    public function checkApiServiceStopStatus()
    {
        try {
            $isRunning = $this->isApiServiceRunning();
            
            if (!$isRunning) {
                $this->loadServiceStatus();
                $this->successMessage = 'Crawler API service stopped successfully!';
                $this->isLoading = false;
                
                // Dispatch success event for toast notification
                $this->dispatch('apiServiceStopped');
            } else {
                // Check if we've been checking for too long (10 seconds max)
                if (!isset($this->apiStopCheckStartTime)) {
                    $this->apiStopCheckStartTime = time();
                }
                
                if (time() - $this->apiStopCheckStartTime > 10) {
                    // Timeout - stop checking
                    $this->isLoading = false;
                    $this->errorMessage = 'API service failed to stop within 10 seconds.';
                    $this->dispatch('apiServiceStopTimeout');
                } else {
                    // Keep checking - dispatch another check in 1 second
                    $this->dispatch('stopApiServiceCheck');
                }
            }
        } catch (\Exception $e) {
            $this->errorMessage = 'Error checking API service stop status: ' . $e->getMessage();
            $this->isLoading = false;
            Log::error('Error checking API service stop status', ['error' => $e->getMessage()]);
        }
    }

    public function resetLoadingStates()
    {
        $this->isLoading = false;
        $this->apiCheckStartTime = null;
        $this->apiStopCheckStartTime = null;
        $this->crawlerCheckStartTime = null;
        $this->crawlerStopCheckStartTime = null;
        $this->loadServiceStatus();
    }


    public function stopService()
    {
        try {
            $this->isLoading = true;
            $this->errorMessage = '';
            $this->successMessage = '';

            // Check if the service is actually running first
            $isRunning = $this->isServiceRunning();
            
            if (!$isRunning) {
                $this->successMessage = 'Continuous crawler service is already stopped.';
                $this->loadServiceStatus();
                return;
            }

            // Use refactored service management
            $config = $this->getServiceConfig('crawler');
            $result = $this->stopServiceHelper($config['launchd_name'], $config['process_name'], $config['display_name']);
            $this->successMessage = $result['message'];

            // Set loading state and dispatch event for background checking
            $this->isLoading = true;
            $this->successMessage = 'Stopping crawler service...';
            $this->crawlerStopCheckStartTime = time(); // Reset check start time
            
            // Dispatch event to check status in background
            $this->dispatch('stopCrawlerServiceCheck');
        } catch (\Exception $e) {
            $this->errorMessage = 'Error stopping service: ' . $e->getMessage();
            session()->flash('error', 'Error stopping service: ' . $e->getMessage());
            Log::error('Error stopping continuous crawler service: ' . $e->getMessage());
            $this->isLoading = false;
        }
    }

    public function checkCrawlerServiceStopStatus()
    {
        try {
            $isRunning = $this->isServiceRunning();
            
            if (!$isRunning) {
                $this->loadServiceStatus();
                $this->successMessage = 'Continuous crawler service stopped successfully!';
                $this->isLoading = false;
                
                // Dispatch success event for toast notification
                $this->dispatch('crawlerServiceStopped');
            } else {
                // Check if we've been checking for too long (10 seconds max)
                if (!isset($this->crawlerStopCheckStartTime)) {
                    $this->crawlerStopCheckStartTime = time();
                }
                
                if (time() - $this->crawlerStopCheckStartTime > 10) {
                    // Timeout - stop checking
                    $this->isLoading = false;
                    $this->errorMessage = 'Crawler service failed to stop within 10 seconds.';
                    $this->dispatch('crawlerServiceStopTimeout');
                } else {
                    // Keep checking - dispatch another check in 1 second
                    $this->dispatch('stopCrawlerServiceCheck');
                }
            }
        } catch (\Exception $e) {
            $this->errorMessage = 'Error checking crawler service stop status: ' . $e->getMessage();
            $this->isLoading = false;
            Log::error('Error checking crawler service stop status', ['error' => $e->getMessage()]);
        }
    }

    public function refreshData()
    {
        $this->loadServiceStatus();
        $this->loadSystemStats();
        $this->loadRecentExecutions();
        $this->loadNotifications();
        $this->loadCrawlerStatsAsync();
    }

    public function serviceStatusChanged()
    {
        $this->loadServiceStatus();
    }

    public function setActiveTab($tab)
    {
        $this->activeTab = $tab;
    }

    private function getMemoryUsage()
    {
        try {
            $response = Http::timeout(5)->get('http://localhost:5002/api/crawl-resources');
            if ($response->successful()) {
                $data = $response->json();
                return $data['memory_usage_percent'] ?? 0;
            }
        } catch (\Exception $e) {
            // Fallback to system command
        }

        try {
            $output = shell_exec('ps -o %mem -p $(pgrep -f "continuous_crawler_service") | tail -1');
            return floatval(trim($output));
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function checkCrawlerApiStatus()
    {
        try {
            $response = Http::timeout(5)->get('http://localhost:5002/api/crawl-health');
            if ($response->successful()) {
                $data = $response->json();
                return $data['status'] === 'healthy';
            }
        } catch (\Exception $e) {
            // Service is not running
        }
        
        return false;
    }

    private function getPhpPath()
    {
        // Try to find PHP in common locations
        $possiblePaths = [
            '/Users/mbutuhescarter/Library/Application Support/Herd/bin/php',
            '/usr/bin/php',
            '/usr/local/bin/php',
            'php' // fallback to PATH
        ];
        
        foreach ($possiblePaths as $path) {
            if ($path === 'php') {
                return $path; // Use PATH fallback
            }
            if (file_exists($path)) {
                return $path;
            }
        }
        
        return 'php'; // Final fallback
    }


    public function clearMessages()
    {
        $this->errorMessage = '';
        $this->successMessage = '';
    }

    public function testNotification()
    {
        $this->successMessage = 'Test notification working!';
        $this->errorMessage = '';
        
        // Log for debugging
        \Log::info('Test notification method called');
        
        // Also try session flash
        session()->flash('success', 'Test notification working!');
    }

    private function getCpuUsage()
    {
        try {
            $response = Http::timeout(5)->get('http://localhost:5002/api/crawl-resources');
            if ($response->successful()) {
                $data = $response->json();
                return $data['cpu_usage_percent'] ?? 0;
            }
        } catch (\Exception $e) {
            // Fallback to system command
        }

        try {
            $output = shell_exec('ps -o %cpu -p $(pgrep -f "continuous_crawler_service") | tail -1');
            return floatval(trim($output));
        } catch (\Exception $e) {
            return 0;
        }
    }

    private function getDiskUsage()
    {
        try {
            $output = shell_exec('df -h /Users/mbutuhescarter/Code/projects/StratagemAI | tail -1');
            $parts = preg_split('/\s+/', trim($output));
            return $parts[4] ?? '0%';
        } catch (\Exception $e) {
            return '0%';
        }
    }

    private function getActiveProcesses()
    {
        try {
            $output1 = shell_exec('pgrep -f "continuous_crawler_service" | wc -l');
            $output2 = shell_exec('pgrep -f "unified_crawler_api" | wc -l');
            return intval(trim($output1)) + intval(trim($output2));
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Check if a service is running using OS-appropriate service management
     */
    private function checkServiceRunning($serviceName, $processName)
    {
        try {
            if (PHP_OS_FAMILY === 'Darwin') {
                return $this->checkLaunchdService($serviceName);
            } elseif (PHP_OS_FAMILY === 'Linux') {
                return $this->checkSystemdService($serviceName);
            }
            
            // Fallback to process check for other OS
            return $this->checkProcessRunning($processName);
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Check if a service is running using launchd (macOS)
     */
    private function checkLaunchdService($serviceName)
    {
        $output = shell_exec("launchctl list | grep {$serviceName} 2>/dev/null");
        if (strpos($output, $serviceName) !== false) {
            $lines = explode("\n", trim($output));
            foreach ($lines as $line) {
                if (strpos($line, $serviceName) !== false) {
                    $parts = preg_split('/\s+/', trim($line));
                    // If the first part is a positive number (PID), the service is running
                    // Negative numbers or dashes indicate the service is stopped
                    if (isset($parts[0]) && is_numeric($parts[0]) && intval($parts[0]) > 0) {
                        return true;
                    }
                }
            }
        }
        return false;
    }

    /**
     * Check if a service is running using systemd (Linux)
     */
    private function checkSystemdService($serviceName)
    {
        $output = shell_exec("systemctl is-active {$serviceName} 2>/dev/null");
        return trim($output) === 'active';
    }

    /**
     * Check if a process is running using pgrep
     */
    private function checkProcessRunning($processName)
{
    try {
        if (PHP_OS_FAMILY === 'Windows') {
            $output = shell_exec("tasklist /FI \"IMAGENAME eq python.exe\" 2>NUL");
            return $output && str_contains($output, 'python.exe');
        }
        $output = shell_exec("pgrep -f \"{$processName}\" | wc -l");
        $count = intval(trim($output));
        return $count > 0;
    } catch (\Exception $e) {
        return false;
    }
}

    /**
     * Stop a service using OS-appropriate service management
     */
    private function stopServiceHelper($launchdName, $processName, $serviceDisplayName)
    {
        $success = false;
        $message = '';

        if (PHP_OS_FAMILY === 'Darwin') {
            $output = shell_exec("launchctl stop {$launchdName} 2>&1");
            $exitCode = shell_exec('echo $?');
            $success = trim($exitCode) === '0';
            $message = $success ? "{$serviceDisplayName} stopped successfully." : "Failed to stop {$serviceDisplayName} via launchctl.";
        } elseif (PHP_OS_FAMILY === 'Linux') {
            // For Linux, we need to map launchd names to systemd names
            $systemdName = str_replace('com.stratagemai.', 'stratagem-', $launchdName);
            $output = shell_exec("sudo systemctl stop {$systemdName} 2>&1");
            $exitCode = shell_exec('echo $?');
            $success = trim($exitCode) === '0';
            $message = $success ? "{$serviceDisplayName} stopped successfully." : "Failed to stop {$serviceDisplayName} via systemctl.";
        } else {
            // Fallback to pkill for other OS
            $command = "pkill -f \"{$processName}\"";
            $output = shell_exec($command);
            $success = true;
            $message = "{$serviceDisplayName} stopped (using fallback method).";
        }

        // If service management failed, try fallback
        if (!$success) {
            $command = "pkill -f \"{$processName}\"";
            $output = shell_exec($command);
            $message = "{$serviceDisplayName} stopped (using fallback method).";
        }

        return ['success' => $success, 'message' => $message];
    }

    /**
     * Get service configuration for different services
     */
    private function getServiceConfig($serviceType)
    {
        $configs = [
            'api' => [
                'launchd_name' => 'com.stratagemai.crawler-api',
                'systemd_name' => 'stratagem-crawler-api',
                'process_name' => 'unified_crawler_api.py',
                'display_name' => 'API service'
            ],
            'crawler' => [
                'launchd_name' => 'com.stratagemai.continuous-crawler',
                'systemd_name' => 'stratagem-continuous-crawler',
                'process_name' => 'production_main.py',
                'display_name' => 'Crawler service'
            ]
        ];

        return $configs[$serviceType] ?? null;
    }

    private function isApiServiceRunning()
    {
        $config = $this->getServiceConfig('api');
        $serviceName = PHP_OS_FAMILY === 'Darwin' ? $config['launchd_name'] : $config['systemd_name'];
        return $this->checkServiceRunning($serviceName, $config['process_name']);
    }

    private function isServiceRunning()
{
    try {
        $response = Http::timeout(5)->withHeaders([
            'X-API-Key' => config('services.crawler_api.key')
        ])->get('http://localhost:5002/api/crawl-resources');
        
        if ($response->successful()) {
            $data = $response->json();
            $activeJobs = $data['resources']['jobs']['active_jobs'] ?? 0;
            $activeProcesses = $data['resources']['jobs']['active_services'] ?? 0;
            return $activeJobs > 0 || $activeProcesses > 0;
        }
        return false;
    } catch (\Exception $e) {
        return false;
    }
}

    public function setDefaultCrawlerStats()
    {
        // Set default values to show UI immediately
        $this->crawlerStats = [
            'keywords' => ['total' => 0, 'active' => 0, 'due_for_crawling' => 0],
            'competitors' => ['total' => 0, 'active' => 0, 'due_for_crawling' => 0],
            'captured_today' => 0,
            'captured_week' => 0,
            'captured_month' => 0,
        ];
        $this->crawlerPerformance = [
            'total_web_crawls' => 0,
            'total_rss_items' => 0,
            'total_rss_matches' => 0,
            'rss_match_rate' => 0,
            'success_rate' => 0,
            'crawler_usage' => ['web' => 0, 'playwright' => 0, 'fallback' => 0],
            'rss_feeds' => ['active' => 0, 'unstable' => 0, 'inactive' => 0],
        ];
        $this->recentActivity = [];
    }

    public function loadCrawlerStatsAsync()
    {
        // This will be called in the background via JavaScript
        $this->dispatch('loadCrawlerStats');
    }

    public function loadCrawlerStats()
    {
        try {
            // Try to get stats from crawler_stats table first
            $this->loadCrawlerStatsFromDatabase();
            
            // Dispatch event to update UI
            $this->dispatch('crawlerStatsLoaded');
            
        } catch (\Exception $e) {
            Log::error('Failed to load crawler stats from database', [
                'error' => $e->getMessage()
            ]);
            
            // Keep default values if database fails
        }
    }

    private function loadCrawlerStatsFromDatabase()
    {
        try {
            // Try to get latest realtime stats from crawler_stats table
            $latestStats = CrawlerStat::getLatestRealtimeStats();
            
            if ($latestStats) {
                // Use comprehensive stats from crawler_stats table
                $this->crawlerStats = $latestStats->getLegacyStatsFormat();
                $this->crawlerPerformance = $latestStats->getLegacyPerformanceFormat();
                $this->recentActivity = $latestStats->recent_crawls ?? [];
                
                // Enhanced stats for the overview
                $this->enhancedStats = [
                    'captured_data' => [
                        'today' => $latestStats->captured_today ?? 0,
                        'yesterday' => $latestStats->captured_yesterday ?? 0,
                        'this_week' => $latestStats->captured_this_week ?? 0,
                        'last_week' => $latestStats->captured_last_week ?? 0,
                        'this_month' => $latestStats->captured_this_month ?? 0,
                        'last_month' => $latestStats->captured_last_month ?? 0,
                        'total' => $latestStats->captured_total ?? 0,
                    ],
                    'performance_metrics' => [
                        'web_crawls' => $latestStats->total_web_crawls ?? 0,
                        'successful_web_crawls' => $latestStats->successful_web_crawls ?? 0,
                        'failed_web_crawls' => $latestStats->failed_web_crawls ?? 0,
                        'web_success_rate' => $latestStats->web_crawl_success_rate ?? 0,
                        'rss_items' => $latestStats->total_rss_items ?? 0,
                        'rss_matches' => $latestStats->total_rss_matches ?? 0,
                        'rss_match_rate' => $latestStats->rss_match_rate ?? 0,
                        'continuous_crawls' => $latestStats->total_continuous_crawls ?? 0,
                        'continuous_success_rate' => $latestStats->continuous_crawl_success_rate ?? 0,
                    ],
                    'crawler_usage' => [
                        'web' => $latestStats->web_crawler_usage ?? 0,
                        'playwright' => $latestStats->playwright_crawler_usage ?? 0,
                        'fallback' => $latestStats->fallback_crawler_usage ?? 0,
                        'rss' => $latestStats->rss_crawler_usage ?? 0,
                    ],
                    'rss_feeds' => [
                        'active' => $latestStats->rss_feeds_active ?? 0,
                        'unstable' => $latestStats->rss_feeds_unstable ?? 0,
                        'inactive' => $latestStats->rss_feeds_inactive ?? 0,
                        'total' => $latestStats->rss_feeds_total ?? 0,
                    ],
                    'system_performance' => [
                        'avg_crawl_duration' => $latestStats->avg_crawl_duration ?? 0,
                        'avg_response_time' => $latestStats->avg_response_time ?? 0,
                        'concurrent_crawls' => $latestStats->concurrent_crawls ?? 0,
                        'queue_size' => $latestStats->queue_size ?? 0,
                    ],
                    'error_tracking' => [
                        'timeout' => $latestStats->timeout_errors ?? 0,
                        'connection' => $latestStats->connection_errors ?? 0,
                        'parsing' => $latestStats->parsing_errors ?? 0,
                        'rate_limit' => $latestStats->rate_limit_hits ?? 0,
                        'total' => $latestStats->total_errors ?? 0,
                    ],
                    'top_performers' => [
                        'keywords' => $latestStats->top_performing_keywords ?? [],
                        'competitors' => $latestStats->top_performing_competitors ?? [],
                    ],
                    'system_info' => $latestStats->system_info ?? [],
                ];
                
                Log::info('Loaded enhanced crawler stats from crawler_stats table', [
                    'last_updated' => $latestStats->last_updated,
                    'stat_timestamp' => $latestStats->stat_timestamp,
                    'captured_today' => $latestStats->captured_today,
                    'web_success_rate' => $latestStats->web_crawl_success_rate
                ]);
            } else {
                // Fallback to direct database queries if no crawler_stats available
                $this->loadFallbackStatsFromDatabase();
                
                Log::info('No crawler_stats found, using fallback database queries');
            }
            
        } catch (\Exception $e) {
            Log::error('Failed to load crawler stats from database', [
                'error' => $e->getMessage()
            ]);
            
            // Final fallback to basic stats
            $this->loadFallbackStatsFromDatabase();
        }
    }

    private function loadFallbackStatsFromDatabase()
    {
        try {
            // Load stats directly from individual tables as fallback
            $totalKeywords = Keyword::count();
            $activeKeywords = Keyword::where('is_active', true)->count();
            $totalCompetitors = Competitor::count();
            $activeCompetitors = Competitor::where('is_active', true)->count();
            
            // Get captured data stats
            $capturedToday = \App\Models\CapturedInformation::whereDate('created_at', today())->count();
            $capturedWeek = \App\Models\CapturedInformation::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count();
            $capturedMonth = \App\Models\CapturedInformation::whereMonth('created_at', now()->month)->count();
            
            $this->crawlerStats = [
                'keywords' => [
                    'total' => $totalKeywords,
                    'active' => $activeKeywords,
                    'due_for_crawling' => Keyword::where('is_active', true)->where('next_crawl_at', '<=', now())->count()
                ],
                'competitors' => [
                    'total' => $totalCompetitors,
                    'active' => $activeCompetitors,
                    'due_for_crawling' => Competitor::where('is_active', true)->where('next_crawl_at', '<=', now())->count()
                ],
                'captured_today' => $capturedToday,
                'captured_week' => $capturedWeek,
                'captured_month' => $capturedMonth
            ];
            
            // Set basic performance stats
            $this->crawlerPerformance = [
                'total_web_crawls' => ContinuousCrawlerExecution::count(),
                'total_rss_items' => 0, // Not available from database
                'total_rss_matches' => 0, // Not available from database
                'rss_match_rate' => 0,
                'success_rate' => 0,
                'crawler_usage' => ['web' => 0, 'playwright' => 0, 'fallback' => 0],
                'rss_feeds' => ['active' => 0, 'unstable' => 0, 'inactive' => 0]
            ];
            
            $this->recentActivity = [];
            
        } catch (\Exception $e) {
            Log::error('Failed to load fallback stats from database', [
                'error' => $e->getMessage()
            ]);
        }
    }

    public function render()
    {
        $breadcrumbs = [
            ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard')],
            ['label' => 'Crawler', 'url' => route('continuous.crawler.management')],
            ['label' => 'Crawler Management'],
        ];

        return view('livewire.continuous-crawler.management')
            ->layout('components.layouts.app', [
                'title' => 'Continuous Crawler Management',
                'breadcrumbs' => $breadcrumbs,
            ]);
    }
}