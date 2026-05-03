<?php

// Test script to see what's starting the services

echo "Testing service startup...\n";

// Kill all existing processes
echo "Killing existing processes...\n";
shell_exec('pkill -9 -f "unified_crawler_api.py"');
shell_exec('pkill -9 -f "continuous_crawler_service.py"');
sleep(2);

// Check if processes are gone
$output = shell_exec('ps aux | grep -E "(unified_crawler_api|continuous_crawler_service)" | grep -v grep');
echo "Processes after kill:\n$output\n";

// Check launchctl status
$output = shell_exec('launchctl list | grep stratagemai');
echo "Launchctl status after kill:\n$output\n";

// Wait a bit
echo "Waiting 5 seconds...\n";
sleep(5);

// Check again
$output = shell_exec('ps aux | grep -E "(unified_crawler_api|continuous_crawler_service)" | grep -v grep');
echo "Processes after wait:\n$output\n";

$output = shell_exec('launchctl list | grep stratagemai');
echo "Launchctl status after wait:\n$output\n";
