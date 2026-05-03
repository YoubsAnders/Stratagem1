<?php

// Test service detection logic

function checkLaunchdService($serviceName) {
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

echo "Testing service detection logic:\n";
echo "API Service Running: " . (checkLaunchdService('com.stratagemai.crawler-api') ? 'Yes' : 'No') . "\n";
echo "Crawler Service Running: " . (checkLaunchdService('com.stratagemai.continuous-crawler') ? 'Yes' : 'No') . "\n";

echo "\nRaw launchctl output:\n";
$output = shell_exec('launchctl list | grep stratagemai');
echo $output;
