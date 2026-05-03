<?php

// Simple test script to debug pagination performance
require_once __DIR__ . '/bootstrap/app.php';

$app = \Illuminate\Foundation\Application::getInstance();
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);

// Simulate being authenticated as a user
\Illuminate\Support\Facades\Auth::login(\App\Models\User::first());

echo "Testing captured data query performance...\n";

$start = microtime(true);

// Test the base query without pagination
$query = \App\Models\CapturedInformation::with(['keyword', 'competitor', 'service']);

// Apply user restrictions (same as in Livewire component)
$user = \Illuminate\Support\Facades\Auth::user();
if (!$user->hasRole('Super Admin')) {
    $userServices = $user->services()->pluck('services.id');
    if ($userServices->isNotEmpty()) {
        $query->whereIn('service_id', $userServices);
    } else {
        $query->whereRaw('1 = 0'); // No results if user has no services
    }
}

echo "Query built in " . round((microtime(true) - $start) * 1000, 2) . "ms\n";

// Test count query
$countStart = microtime(true);
$totalCount = $query->count();
echo "Count query ($totalCount records) took " . round((microtime(true) - $countStart) * 1000, 2) . "ms\n";

// Test first 50 records
$fetchStart = microtime(true);
$records = $query->take(50)->get();
echo "Fetch 50 records took " . round((microtime(true) - $fetchStart) * 1000, 2) . "ms\n";

echo "Total time: " . round((microtime(true) - $start) * 1000, 2) . "ms\n";
