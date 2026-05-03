<?php

// Debug script to see what's starting the services

echo "Checking current service status...\n";

// Check launchctl status
$output = shell_exec('launchctl list | grep stratagemai');
echo "Launchctl status:\n$output\n";

// Check processes
$output = shell_exec('ps aux | grep -E "(unified_crawler_api|continuous_crawler_service)" | grep -v grep');
echo "Running processes:\n$output\n";

// Check if API is responding
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://localhost:5002/api/health');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 2);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "API response (HTTP $httpCode):\n";
if ($response) {
    echo substr($response, 0, 200) . "...\n";
} else {
    echo "No response\n";
}
