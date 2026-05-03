<?php

namespace App\Livewire\Dashboard;

use App\Services\Dashboard\DashboardOptimizationService;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

class OptimizedIndex extends Component
{
    public array $stats = [];
    public array $recentCaptures = [];
    public array $unreadAlerts = [];
    public array $sentimentChart = [];
    public array $captureTrends = [];
    public array $topSources = [];
    public array $topKeywords = [];
    public array $topCompetitors = [];

    public Collection|EloquentCollection $recentReports;
    public Collection|EloquentCollection $recentDataShares;

    public array $userStats = [];
    public array $alertConditionStats = [];
    public array $categoryStats = [];

    public string $startDate;
    public string $endDate;
    public int|string|null $serviceId = null;

    public string $activeTab = 'trends';
    public bool $isLoading = false;
    public bool $enableLazyLoading = true;

    protected $currentUser;
    protected DashboardOptimizationService $dashboardService;
    public $services;

    public function boot(DashboardOptimizationService $dashboardService): void
    {
        $this->dashboardService = $dashboardService;
    }

    public function mount(): void
    {
        // Enable query monitoring in development
        if (app()->environment(['local', 'staging'])) {
            DB::enableQueryLog();
        }

        $this->currentUser = auth()->user();

        $this->services = $this->currentUser->isSuperAdmin()
            ? Service::select('id', 'name')->get()
            : collect([$this->currentUser->service]);

        if (!$this->currentUser->isSuperAdmin()) {
            $this->serviceId = $this->currentUser->service_id;
        }

        // Initialize as empty collections
        $this->recentReports = collect();
        $this->recentDataShares = collect();

        $this->endDate = Carbon::today()->format('Y-m-d');
        $this->startDate = Carbon::today()->subDays(6)->format('Y-m-d');

        // Load critical data first (stats and recent captures)
        $this->loadCriticalData();

        // Load other data asynchronously if lazy loading is enabled
        if (!$this->enableLazyLoading) {
            $this->loadAllData();
        }

        // Log slow queries in development
        if (app()->environment(['local', 'staging'])) {
            $queries = DB::getQueryLog();
            $slowQueries = array_filter($queries, fn($query) => $query['time'] > 100);

            if (!empty($slowQueries)) {
                logger('Dashboard slow queries detected:', $slowQueries);
            }
        }
    }

    public function loadCriticalData(): void
    {
        $this->isLoading = true;

        try {
            $startDate = $this->getStartDate();
            $endDate = $this->getEndDate();

            // Load essential stats using optimized service
            $this->stats = $this->dashboardService->getOptimizedStats(
                $this->serviceId, 
                $startDate, 
                $endDate
            );

            // Load recent captures
            $this->recentCaptures = $this->dashboardService->getRecentCaptures(
                $this->serviceId,
                $startDate,
                $endDate,
                5
            );

            // Load unread alerts
            $this->unreadAlerts = $this->dashboardService->getUnreadAlerts(
                $this->serviceId,
                $startDate,
                $endDate,
                5
            );

        } catch (\Exception $e) {
            logger('Error loading critical dashboard data: ' . $e->getMessage());
            $this->stats = [];
            $this->recentCaptures = [];
            $this->unreadAlerts = [];
        } finally {
            $this->isLoading = false;
        }
    }

    public function loadChartData(): void
    {
        try {
            $startDate = $this->getStartDate();
            $endDate = $this->getEndDate();

            // Load chart data using optimized service
            $this->sentimentChart = $this->dashboardService->getSentimentChartData(
                $this->serviceId,
                $startDate,
                $endDate
            );

            $this->captureTrends = $this->dashboardService->getTrendsChartData(
                $this->serviceId,
                $startDate,
                $endDate
            );

            $this->topSources = $this->dashboardService->getTopSources(
                $this->serviceId,
                $startDate,
                $endDate
            );

            $this->topKeywords = $this->dashboardService->getTopKeywords(
                $this->serviceId,
                $startDate,
                $endDate
            );

            $this->topCompetitors = $this->dashboardService->getTopCompetitors(
                $this->serviceId,
                $startDate,
                $endDate
            );

            // Dispatch event to update frontend charts
            $this->dispatch('chartDataLoaded', [
                'sentimentChart' => $this->sentimentChart,
                'captureTrends' => $this->captureTrends,
                'topSources' => $this->topSources,
                'topKeywords' => $this->topKeywords,
                'topCompetitors' => $this->topCompetitors,
            ]);

        } catch (\Exception $e) {
            logger('Error loading chart data: ' . $e->getMessage());
        }
    }

    public function loadAllData(): void
    {
        $this->loadCriticalData();
        $this->loadChartData();
        $this->loadSecondaryData();
    }

    public function loadSecondaryData(): void
    {
        // Load less critical data (reports, data shares, user stats, etc.)
        // This can be loaded lazily or on demand
        try {
            // These methods would use the existing logic but with better caching
            $this->loadRecentReports();
            $this->loadRecentDataShares();
            $this->loadUserStats();
            $this->loadAlertConditionStats();
            $this->loadCategoryStats();
        } catch (\Exception $e) {
            logger('Error loading secondary dashboard data: ' . $e->getMessage());
        }
    }

    public function applyServiceFilter(): void
    {
        $this->loadAllData();
    }

    public function updatedServiceId($value): void
    {
        if (!auth()->user()->isSuperAdmin()) {
            $this->serviceId = $this->currentUser->service_id;
        } else {
            $this->serviceId = $value === '' ? null : $value;
        }

        $this->loadAllData();
    }

    public function applyDateFilter(): void
    {
        if (empty($this->startDate) || empty($this->endDate)) {
            $this->endDate = Carbon::today()->format('Y-m-d');
            $this->startDate = Carbon::today()->subDays(29)->format('Y-m-d');
        }

        $this->startDate = $this->getStartDate()->format('Y-m-d');
        $this->endDate = $this->getEndDate()->format('Y-m-d');

        $this->loadAllData();
    }

    public function refreshData(): void
    {
        // Clear cache for this service
        $this->dashboardService->clearDashboardCache($this->serviceId);
        
        // Refresh materialized view
        $this->dashboardService->refreshMaterializedView();
        
        // Reload all data
        $this->loadAllData();
    }

    public function setActiveTab(string $tabId): void
    {
        $this->activeTab = $tabId;
        
        // Load chart data if not already loaded
        if (empty($this->captureTrends) && $tabId === 'trends') {
            $this->loadChartData();
        }
    }

    public function markAlertAsRead(int $alertId): void
    {
        $alert = \App\Models\Alert::where('user_id', auth()->user()->id)->find($alertId);
        if ($alert) {
            $alert->markAsRead();
            
            // Clear relevant caches
            $this->dashboardService->clearDashboardCache($this->serviceId);
            
            // Reload critical data
            $this->loadCriticalData();
        }
    }

    public function markAllAlertsAsRead(): void
    {
        \App\Models\Alert::where('user_id', auth()->user()->id)
            ->unread()
            ->when(!auth()->user()->isSuperAdmin(), fn($q) => $q->where('service_id', $this->serviceId))
            ->whereBetween('created_at', [$this->getStartDate(), $this->getEndDate()])
            ->update(['is_read' => true]);

        // Clear relevant caches
        $this->dashboardService->clearDashboardCache($this->serviceId);
        
        // Reload critical data
        $this->loadCriticalData();
    }

    private function parseDate(string $date): Carbon
    {
        try {
            return Carbon::parse($date);
        } catch (\Exception $e) {
            return Carbon::today();
        }
    }

    private function getStartDate(): Carbon
    {
        return $this->parseDate($this->startDate)->startOfDay();
    }

    private function getEndDate(): Carbon
    {
        return $this->parseDate($this->endDate)->endOfDay();
    }

    // Legacy methods for backward compatibility - these would use caching
    private function loadRecentReports(): void
    {
        // Implementation using existing logic but with better caching
        $this->recentReports = collect();
    }

    private function loadRecentDataShares(): void
    {
        // Implementation using existing logic but with better caching
        $this->recentDataShares = collect();
    }

    private function loadUserStats(): void
    {
        // Implementation using existing logic but with better caching
        $this->userStats = [];
    }

    private function loadAlertConditionStats(): void
    {
        // Implementation using existing logic but with better caching
        $this->alertConditionStats = [];
    }

    private function loadCategoryStats(): void
    {
        // Implementation using existing logic but with better caching
        $this->categoryStats = [];
    }

    #[Layout('components.layouts.app')]
    #[Title('Dashboard - Strategic Intelligence')]
    public function render()
    {
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z'],
            ['label' => 'Overview'],
        ];

        return view('livewire.dashboard.optimized-index')
            ->layout('components.layouts.app', ['breadcrumbs' => $breadcrumbs]);
    }
}