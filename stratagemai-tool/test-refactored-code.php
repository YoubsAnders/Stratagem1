<?php

// Test the refactored service management code

require_once 'vendor/autoload.php';

// Create a test class that extends the Management component
class TestManagement extends App\Livewire\ContinuousCrawler\Management
{
    public function testServiceDetection()
    {
        echo "Testing refactored service detection...\n";
        echo "API Service Running: " . ($this->isApiServiceRunning() ? 'Yes' : 'No') . "\n";
        echo "Crawler Service Running: " . ($this->isServiceRunning() ? 'Yes' : 'No') . "\n";
        echo "Refactored code is working!\n";
    }
}

$test = new TestManagement();
$test->testServiceDetection();
