<?php

use App\Livewire\Dashboard;
use App\Livewire\Admin\Alerts;
use App\Livewire\Admin\Profile;
use App\Livewire\Admin\Reports;
use App\Livewire\Reports as ReportsComponent;
use App\Livewire\Admin\Settings;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Livewire\CapturedData\SummarizationLogList;

Route::get('/', function () {
    return redirect()->route('login');
});

// Language switching route
Route::get('/language/{locale}', function ($locale) {
    if (in_array($locale, ['en', 'fr'])) {
        session(['locale' => $locale]);
        
        // Update user preference if authenticated
        if (auth()->check()) {
            auth()->user()->update(['locale' => $locale]);
        }
    }
    
    return redirect()->back();
})->name('language.switch');

Route::middleware(['auth', 'verified'])->prefix('admin')->group(function () {
    Route::get('/dashboard', \App\Livewire\Dashboard\Index::class)->name('dashboard');
    Route::get('/continuous-crawler', \App\Livewire\ContinuousCrawler\Management::class)->name('continuous.crawler.management');

    Route::group(['prefix' => '/keywords'], function () {
        Route::get('/managment', \App\Livewire\Admin\Keywords\Index::class)->name('admin.keywords.management');
    });
    Route::group(['prefix' => '/competitors'], function () {
        Route::get('/management', \App\Livewire\Admin\Competitors\Index::class)->name('admin.competitors.management');
    });

    Route::group(['prefix' => '/categories'], function () {
        Route::get('/managment', \App\Livewire\Admin\Categories\Index::class)->name('admin.categories.management');
    });
    Route::group(['prefix' => '/captured-data'], function () {
        Route::get('/management', \App\Livewire\CapturedData\Index::class)->name('captured-data');
        Route::get('/summarization-logs', SummarizationLogList::class)->name('captured-data.summarization-logs.index');
    });
    Route::get('/alerts', Alerts::class)->name('alerts');
    Route::get('/reports', ReportsComponent::class)->name('reports');

        // User Management - requires user.view permission
        Route::group(['prefix' => '/reports'], function () {
            Route::get('/management', \App\Livewire\Admin\Reports\Index::class)->name('admin.reports.management')->middleware('permission:user.view');
        });

    // Configuration Management
    Route::group(['prefix' => '/configurations'], function () {
        Route::get('/country-selector', \App\Livewire\Admin\Configurations\CountrySelector::class)->name('admin.configurations.country-selector');
        Route::get('/geographic-focuses', \App\Livewire\Admin\Configurations\GeographicFocuses::class)->name('admin.configurations.geographic-focuses');
        Route::get('/languages', \App\Livewire\Admin\Configurations\Languages::class)->name('admin.configurations.languages');
        Route::get('/source-preferences', \App\Livewire\Admin\Configurations\SourcePreferences::class)->name('admin.configurations.source-preferences');
        Route::get('/source-exclusions', \App\Livewire\Admin\Configurations\SourceExclusions::class)->name('admin.configurations.source-exclusions');
        Route::get('/alert-conditions', \App\Livewire\Admin\Configurations\AlertConditions::class)->name('admin.configurations.alert-conditions');
    });
   
    // Role Management - requires role.view permission
    Route::group(['prefix' => '/roles'], function () {
        Route::get('/management', \App\Livewire\Admin\Roles\Index::class)->name('admin.roles.management')->middleware('permission:role.view');
    });

    // User Management - requires user.view permission
    Route::group(['prefix' => '/users'], function () {
        Route::get('/management', \App\Livewire\Admin\Users\Index::class)->name('admin.users.management')->middleware('permission:user.view');
    });

    // Service Management - requires service.view permission
    Route::group(['prefix' => '/services'], function () {
        Route::get('/management', \App\Livewire\Admin\Services\Index::class)->name('admin.services.management')->middleware('permission:service.view');
    });
    // Sources Management - requires source.view permission
    Route::group(['prefix' => '/sources'], function () {
        Route::get('/management', \App\Livewire\Admin\Sources\Index::class)->name('admin.sources.management')->middleware('permission:source.view');
    });

    // Profile routes
    Route::get('/profile', Profile::class)->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Settings - requires admin permission
    Route::get('/settings', Settings::class)->name('settings')->middleware('permission:admin');
    
    // Jobs Management - requires crawler jobs view permission
    Route::get('/jobs', \App\Livewire\Jobs\Management::class)->name('jobs.management')->middleware('permission:crawler.jobs.view');
});

Route::get('/exports/download/{filename}/{format}', function ($filename, $format) {
    $path = storage_path("app/public/{$filename}");
    if (!file_exists($path)) {
        abort(404);
    }
    return response()->download($path);
})->name('exports.download');

require __DIR__ . '/auth.php';