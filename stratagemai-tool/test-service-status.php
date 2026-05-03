<?php

// Test script to check service status detection

function isApiServiceRunning() {
    try {
        // Detect OS and use appropriate service management
        if (PHP_OS_FAMILY === 'Darwin') {
            // macOS - use launchctl
            $output = shell_exec('launchctl list | grep com.stratagemai.crawler-api 2>/dev/null');
            if (strpos($output, 'com.stratagemai.crawler-api') !== false) {
                // Check if the service is actually running (not just listed)
                $lines = explode("\n", trim($output));
                foreach ($lines as $line) {
                    if (strpos($line, 'com.stratagemai.crawler-api') !== false) {
                        $parts = preg_split('/\s+/', trim($line));
                        // If the first part is a number (PID), the service is running
                        if (isset($parts[0]) && is_numeric($parts[0])) {
                            return true;
                        }
                    }
                }
            }
        }
        
        // Fallback to process check for all OS
        $output = shell_exec('pgrep -f "unified_crawler_api.py" | wc -l');
        $count = intval(trim($output));
        return $count > 0;
    } catch (\Exception $e) {
        return false;
    }
}

function isServiceRunning() {
    try {
        // Detect OS and use appropriate service management
        if (PHP_OS_FAMILY === 'Darwin') {
            // macOS - use launchctl
            $output = shell_exec('launchctl list | grep com.stratagemai.continuous-crawler 2>/dev/null');
            if (strpos($output, 'com.stratagemai.continuous-crawler') !== false) {
                // Check if the service is actually running (not just listed)
                $lines = explode("\n", trim($output));
                foreach ($lines as $line) {
                    if (strpos($line, 'com.stratagemai.continuous-crawler') !== false) {
                        $parts = preg_split('/\s+/', trim($line));
                        // If the first part is a number (PID), the service is running
                        if (isset($parts[0]) && is_numeric($parts[0])) {
                            return true;
                        }
                    }
                }
            }
        }
        
        // Fallback to process check for all OS
        $output = shell_exec('pgrep -f "continuous_crawler_service.py" | wc -l');
        $count = intval(trim($output));
        return $count > 0;
    } catch (\Exception $e) {
        return false;
    }
}

echo "Current Service Status:\n";
echo "======================\n";
echo "API Service Running: " . (isApiServiceRunning() ? 'Yes' : 'No') . "\n";
echo "Crawler Service Running: " . (isServiceRunning() ? 'Yes' : 'No') . "\n";

echo "\nLaunchctl Status:\n";
echo "================\n";
$output = shell_exec('launchctl list | grep stratagemai');
echo $output;

echo "\nProcess Status:\n";
echo "===============\n";
$apiProcesses = shell_exec('pgrep -f "unified_crawler_api.py" | wc -l');
$crawlerProcesses = shell_exec('pgrep -f "continuous_crawler_service.py" | wc -l');
echo "API Processes: " . trim($apiProcesses) . "\n";
echo "Crawler Processes: " . trim($crawlerProcesses) . "\n";
