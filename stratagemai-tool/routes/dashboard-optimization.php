<?php

use App\Livewire\Dashboard\OptimizedIndex;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Dashboard Optimization Routes
|--------------------------------------------------------------------------
|
| Routes for the optimized dashboard implementation. These can be used
| to gradually migrate from the original dashboard to the optimized version.
|
*/

// Optimized dashboard route (can replace the original dashboard route)
Route::middleware(['auth', 'verified'])->group(function () {
    
    // New optimized dashboard route
    Route::get('/dashboard-optimized', OptimizedIndex::class)
        ->name('dashboard.optimized');
    
    // Route to replace the original dashboard (uncomment when ready to switch)
    // Route::get('/dashboard', OptimizedIndex::class)->name('dashboard');
    
});

// API routes for dashboard performance monitoring
Route::middleware(['auth', 'api'])->prefix('api/dashboard')->group(function () {
    
    Route::get('/performance-metrics', function () {
        $monitor = app(\App\Services\Dashboard\DashboardPerformanceMonitor::class);
        return response()->json($monitor->getMetricsSummary());
    })->name('api.dashboard.performance');
    
    Route::get('/performance-health', function () {
        $monitor = app(\App\Services\Dashboard\DashboardPerformanceMonitor::class);
        return response()->json([
            'healthy' => $monitor->isPerformanceHealthy(),
            'alerts' => $monitor->getPerformanceAlerts(),
            'suggestions' => $monitor->suggestOptimizations()
        ]);
    })->name('api.dashboard.health');
    
    Route::post('/refresh-stats', function () {
        \App\Jobs\RefreshDashboardStatsJob::dispatch();
        return response()->json(['message' => 'Dashboard stats refresh queued']);
    })->name('api.dashboard.refresh');
    
});