<?php

// app/Console/Commands/MonitorAggregates.php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\HistoricalAggregate;
use Carbon\Carbon;

class MonitorAggregates extends Command
{
    protected $signature = 'aggregates:monitor';

    protected $description = 'Monitor aggregate data completeness';

    public function handle()
    {
        $periods = [
            'hourly' => now()->subHour(),
            'daily' => now()->subDay(),
            'weekly' => now()->subWeek()
        ];

        foreach ($periods as $period => $cutoff) {
            $count = HistoricalAggregate::where('period_type', $period)
                ->where('period_start', '>=', $cutoff)
                ->count();

            $expected = $period === 'hourly' ? 60 : ($period === 'daily' ? 24 : 7);
            $coverage = ($count / $expected) * 100;

            $this->line("{$period}: {$count}/{$expected} ({$coverage}%)");

            if ($coverage < 90) {
                $this->error("Incomplete {$period} aggregates!");
                // Send notification or trigger alert
            }
        }
    }
}