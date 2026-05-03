<?php

// app/Console/Commands/GenerateAggregates.php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\HistoricalAggregator;

class GenerateAggregates extends Command
{
    protected $signature = 'aggregates:generate 
        {period : hourly|daily|weekly|monthly}
        {--backfill : Generate historical aggregates}
        {--start= : Start date for backfill (Y-m-d)}
        {--end= : End date for backfill (Y-m-d)}';

    protected $description = 'Generate historical aggregates for alert conditions';

    public function handle(HistoricalAggregator $aggregator)
    {
        $period = $this->argument('period');

        if ($this->option('backfill')) {
            $this->backfill($aggregator, $period);
        } else {
            $this->generateCurrent($aggregator, $period);
        }
    }

    protected function generateCurrent(HistoricalAggregator $aggregator, string $period): void
    {
        $this->info("Generating {$period} aggregates...");
        $aggregator->generateAggregates($period);
        $this->info("{$period} aggregates generated successfully.");
    }

    protected function backfill(HistoricalAggregator $aggregator, string $period): void
    {
        $start = $this->option('start') ? now()->parse($this->option('start')) : now()->subMonth();
        $end = $this->option('end') ? now()->parse($this->option('end')) : now();

        $this->info("Backfilling {$period} aggregates from {$start->toDateString()} to {$end->toDateString()}");

        $periodRange = $period === 'hourly'
            ? $start->toPeriod($end, '1 hour')
            : $start->toPeriod($end, "1 {$period}");

        $bar = $this->output->createProgressBar(count($periodRange));

        $aggregator->generateBackfill($periodRange, $period);

        $bar->finish();
        $this->newLine();
        $this->info("Backfill completed successfully.");
    }
}