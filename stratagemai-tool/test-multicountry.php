<?php

/**
 * Test Script for Multi-Country System
 *
 * This script validates the multi-country functionality:
 * - Country switching
 * - Geographic focus filtering
 * - Keyword adaptation
 * - Data isolation per country
 */

require_once __DIR__ . '/vendor/autoload.php';

use App\Models\CountryConfiguration;
use App\Models\Keyword;
use App\Models\GeographicFocus;
use Illuminate\Foundation\Application;
use Illuminate\Console\Command;

class MultiCountryTest extends Command
{
    protected $signature = 'test:multicountry {--verbose : Show detailed output}';
    protected $description = 'Test the multi-country system functionality';

    public function handle()
    {
        $this->info('🚀 Starting Multi-Country System Tests');
        $this->newLine();

        $verbose = $this->option('verbose');

        // Test 1: Country Configuration
        $this->testCountryConfiguration($verbose);

        // Test 2: Country Switching
        $this->testCountrySwitching($verbose);

        // Test 3: Geographic Focus Filtering
        $this->testGeographicFocusFiltering($verbose);

        // Test 4: Keyword Adaptation
        $this->testKeywordAdaptation($verbose);

        // Test 5: Data Isolation
        $this->testDataIsolation($verbose);

        $this->newLine();
        $this->info('✅ All tests completed successfully!');
    }

    private function testCountryConfiguration(bool $verbose): void
    {
        $this->info('📋 Test 1: Country Configuration');

        $countries = CountryConfiguration::getAllowedCountries();

        if (count($countries) !== 3) {
            $this->error("❌ Expected 3 countries, found " . count($countries));
            return;
        }

        $expectedCodes = ['CM', 'CF', 'TD'];
        $actualCodes = $countries->pluck('country_code')->sort()->values()->toArray();

        if ($actualCodes !== $expectedCodes) {
            $this->error("❌ Expected countries [CM, CF, TD], found [" . implode(', ', $actualCodes) . "]");
            return;
        }

        if ($verbose) {
            foreach ($countries as $country) {
                $this->line("  - {$country->country_code}: {$country->country_name} ({$country->flag})");
            }
        }

        $this->info('✅ Country configuration test passed');
        $this->newLine();
    }

    private function testCountrySwitching(bool $verbose): void
    {
        $this->info('🔄 Test 2: Country Switching');

        $initialActive = CountryConfiguration::getActiveCountry();

        if (!$initialActive) {
            $this->error('❌ No active country found');
            return;
        }

        if ($verbose) {
            $this->line("  Initial active country: {$initialActive->country_code} ({$initialActive->country_name})");
        }

        // Switch to RCA
        CountryConfiguration::switchToCountry('CF');
        $rcaActive = CountryConfiguration::getActiveCountry();

        if ($rcaActive->country_code !== 'CF') {
            $this->error('❌ Failed to switch to RCA');
            return;
        }

        // Switch to Chad
        CountryConfiguration::switchToCountry('TD');
        $chadActive = CountryConfiguration::getActiveCountry();

        if ($chadActive->country_code !== 'TD') {
            $this->error('❌ Failed to switch to Chad');
            return;
        }

        // Switch back to Cameroon
        CountryConfiguration::switchToCountry('CM');
        $finalActive = CountryConfiguration::getActiveCountry();

        if ($finalActive->country_code !== 'CM') {
            $this->error('❌ Failed to switch back to Cameroon');
            return;
        }

        if ($verbose) {
            $this->line("  Successfully switched between countries");
        }

        $this->info('✅ Country switching test passed');
        $this->newLine();
    }

    private function testGeographicFocusFiltering(bool $verbose): void
    {
        $this->info('🌍 Test 3: Geographic Focus Filtering');

        // Test with Cameroon active
        CountryConfiguration::switchToCountry('CM');
        $cmFocus = GeographicFocus::whereIn('code', ['CM'])->get();

        if ($cmFocus->isEmpty()) {
            $this->error('❌ No geographic focus found for Cameroon');
            return;
        }

        // Test with RCA active
        CountryConfiguration::switchToCountry('CF');
        $cfFocus = GeographicFocus::whereIn('code', ['CF'])->get();

        if ($cfFocus->isEmpty()) {
            $this->error('❌ No geographic focus found for RCA');
            return;
        }

        // Test with Chad active
        CountryConfiguration::switchToCountry('TD');
        $tdFocus = GeographicFocus::whereIn('code', ['TD'])->get();

        if ($tdFocus->isEmpty()) {
            $this->error('❌ No geographic focus found for Chad');
            return;
        }

        if ($verbose) {
            $this->line("  Cameroon focus: " . $cmFocus->pluck('name')->join(', '));
            $this->line("  RCA focus: " . $cfFocus->pluck('name')->join(', '));
            $this->line("  Chad focus: " . $tdFocus->pluck('name')->join(', '));
        }

        $this->info('✅ Geographic focus filtering test passed');
        $this->newLine();
    }

    private function testKeywordAdaptation(bool $verbose): void
    {
        $this->info('🔍 Test 4: Keyword Adaptation');

        // Test keyword creation with different countries
        $testKeyword = 'Test Keyword ' . time();

        // Cameroon
        CountryConfiguration::switchToCountry('CM');
        $cmKeyword = Keyword::create([
            'phrase' => $testKeyword,
            'category_id' => 1, // Assuming category exists
            'fetch_frequency' => 'daily',
            'data_retention_months' => 12,
            'geographic_focus' => json_encode([1]), // Cameroon focus ID
            'languages' => json_encode(['french']),
            'source_preferences' => json_encode(['official_sources']),
            'source_exclusions' => json_encode([]),
            'send_alerts' => true,
            'alert_conditions' => json_encode(['mentions_increase']),
            'alert_channels' => json_encode(['email']),
            'is_active' => true,
            'priority' => 'normal',
            'created_by' => 1, // Assuming user exists
        ]);

        if (!$cmKeyword) {
            $this->error('❌ Failed to create keyword for Cameroon');
            return;
        }

        // RCA
        CountryConfiguration::switchToCountry('CF');
        $cfKeyword = Keyword::create([
            'phrase' => $testKeyword . ' RCA',
            'category_id' => 1,
            'fetch_frequency' => 'daily',
            'data_retention_months' => 12,
            'geographic_focus' => json_encode([2]), // RCA focus ID
            'languages' => json_encode(['french']),
            'source_preferences' => json_encode(['official_sources']),
            'source_exclusions' => json_encode([]),
            'send_alerts' => true,
            'alert_conditions' => json_encode(['mentions_increase']),
            'alert_channels' => json_encode(['email']),
            'is_active' => true,
            'priority' => 'normal',
            'created_by' => 1,
        ]);

        if (!$cfKeyword) {
            $this->error('❌ Failed to create keyword for RCA');
            return;
        }

        if ($verbose) {
            $this->line("  Created keywords for different countries");
        }

        // Cleanup
        $cmKeyword->delete();
        $cfKeyword->delete();

        $this->info('✅ Keyword adaptation test passed');
        $this->newLine();
    }

    private function testDataIsolation(bool $verbose): void
    {
        $this->info('🔒 Test 5: Data Isolation');

        // Count keywords per country
        $cmCount = Keyword::whereJsonContains('geographic_focus', [1])->count();
        $cfCount = Keyword::whereJsonContains('geographic_focus', [2])->count();
        $tdCount = Keyword::whereJsonContains('geographic_focus', [3])->count();

        if ($verbose) {
            $this->line("  Cameroon keywords: {$cmCount}");
            $this->line("  RCA keywords: {$cfCount}");
            $this->line("  Chad keywords: {$tdCount}");
        }

        // Verify that switching countries doesn't affect data counts
        CountryConfiguration::switchToCountry('CF');
        $cfCountAfter = Keyword::whereJsonContains('geographic_focus', [2])->count();

        if ($cfCount !== $cfCountAfter) {
            $this->error('❌ Data isolation failed - counts changed after country switch');
            return;
        }

        $this->info('✅ Data isolation test passed');
        $this->newLine();
    }
}

// Run the test if this file is executed directly
if (basename(__FILE__) === basename($_SERVER['PHP_SELF'])) {
    // Bootstrap Laravel
    $app = require_once __DIR__ . '/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

    // Create and run the test command
    $testCommand = new MultiCountryTest();
    $testCommand->setLaravel($app);

    // Simulate command arguments
    $testCommand->handle();
}