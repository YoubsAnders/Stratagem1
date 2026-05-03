<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ContinuousCrawlerConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $configs = [
            [
                'key' => 'interval_hours',
                'value' => json_encode(3),
                'description' => 'Default interval between crawls in hours'
            ],
            [
                'key' => 'max_concurrent_executions',
                'value' => json_encode(2),
                'description' => 'Maximum number of concurrent crawl executions'
            ],
            [
                'key' => 'memory_limit_mb',
                'value' => json_encode(6144),
                'description' => 'Memory limit per execution in MB (75% of 8GB)'
            ],
            [
                'key' => 'cpu_limit_percent',
                'value' => json_encode(80),
                'description' => 'CPU usage limit per execution percentage'
            ],
            [
                'key' => 'execution_timeout_minutes',
                'value' => json_encode(60),
                'description' => 'Maximum execution time in minutes'
            ],
            [
                'key' => 'max_retries',
                'value' => json_encode(3),
                'description' => 'Maximum number of retries for failed executions'
            ],
            [
                'key' => 'retry_delay_minutes',
                'value' => json_encode(15),
                'description' => 'Delay between retries in minutes'
            ],
            [
                'key' => 'failure_threshold',
                'value' => json_encode(3),
                'description' => 'Number of consecutive failures before disabling a target'
            ],
            [
                'key' => 'peak_hours',
                'value' => json_encode([
                    'enabled' => true,
                    'start_hour' => 22, // 10 PM
                    'end_hour' => 6,    // 6 AM
                    'reduced_interval_hours' => 6 // Longer interval during peak hours
                ]),
                'description' => 'Peak hours configuration for reduced crawling'
            ],
            [
                'key' => 'priority_weights',
                'value' => json_encode([
                    'high' => 1.0,    // High priority gets normal interval
                    'medium' => 1.5,  // Medium priority gets 1.5x interval
                    'low' => 2.0      // Low priority gets 2x interval
                ]),
                'description' => 'Priority-based interval multipliers'
            ],
            [
                'key' => 'notifications',
                'value' => json_encode([
                    'service_failure' => true,
                    'execution_failure' => true,
                    'resource_warning' => true,
                    'configuration_change' => false
                ]),
                'description' => 'Notification preferences'
            ]
        ];

        foreach ($configs as $config) {
            DB::table('continuous_crawler_config')->updateOrInsert(
                ['key' => $config['key']],
                $config
            );
        }
    }
}
