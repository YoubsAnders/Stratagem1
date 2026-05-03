<?php

// app/Services/HistoricalAggregator.php

namespace App\Services;

use App\Models\Keyword;
use App\Models\Competitor;
use App\Models\HistoricalAggregate;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class HistoricalAggregator
{
    protected array $metrics = [
        'keyword' => [
            'volume_count' => [
                'query' => 'COUNT(*)',
                'where' => []
            ],
            'avg_sentiment' => [
                'query' => 'AVG(sentiment_score)',
                'where' => [['sentiment_score', 'IS NOT', null]]
            ],
            'engagement_score' => [
                'query' => 'AVG(JSON_EXTRACT(crawl_metadata, "$.engagement"))',
                'where' => [['crawl_metadata->engagement', 'IS NOT', null]]
            ]
        ],
        'competitor' => [
            'mention_count' => [
                'query' => 'COUNT(*)',
                'where' => []
            ],
            'share_of_voice' => [
                'query' => 'COUNT(*)', // Will be calculated relative to competitors
                'where' => []
            ]
        ]
    ];

    public function generateAggregates(string $periodType): void
    {
        $this->generateForPeriod($periodType, now()->sub($this->getPeriodDuration($periodType)), now());
    }

    public function generateBackfill(CarbonPeriod $period, string $periodType): void
    {
        foreach ($period as $date) {
            $start = $date->copy();
            $end = $date->copy()->add($this->getPeriodDuration($periodType));
            $this->generateForPeriod($periodType, $start, $end);
        }
    }

    protected function generateForPeriod(string $periodType, \DateTimeInterface $start, \DateTimeInterface $end): void
    {
        DB::transaction(function () use ($periodType, $start, $end) {
            $this->generateKeywordAggregates($periodType, $start, $end);
            $this->generateCompetitorAggregates($periodType, $start, $end);
            $this->calculateDerivedMetrics($periodType, $start, $end);
        });
    }

    protected function generateKeywordAggregates(string $periodType, \DateTimeInterface $start, \DateTimeInterface $end): void
    {
        foreach ($this->metrics['keyword'] as $metricType => $config) {
            $query = DB::table('captured_information')
                ->selectRaw("monitorable_id, {$config['query']} as value, COUNT(*) as count")
                ->whereBetween('date_captured', [$start, $end])
                ->where('monitorable_type', \App\Models\Keyword::class)
                ->whereNotNull('monitorable_id')
                ->groupBy('monitorable_id');

            foreach ($config['where'] as $condition) {
                $query->where(...$condition);
            }

            $results = $query->get();

            foreach ($results as $result) {
                HistoricalAggregate::updateOrCreate([
                    'monitorable_id' => $result->monitorable_id,
                    'monitorable_type' => 'keyword',
                    'period_type' => $periodType,
                    'period_start' => $start,
                    'metric_type' => $metricType
                ], [
                    'period_end' => $end,
                    'metric_value' => $result->value,
                    'data_points' => $result->count
                ]);
            }
        }
    }

    protected function generateCompetitorAggregates(string $periodType, \DateTimeInterface $start, \DateTimeInterface $end): void
    {
        foreach ($this->metrics['competitor'] as $metricType => $config) {
            $query = DB::table('captured_information')
                ->selectRaw("monitorable_id, {$config['query']} as value, COUNT(*) as count")
                ->whereBetween('date_captured', [$start, $end])
                ->where('monitorable_type', \App\Models\Competitor::class)
                ->whereNotNull('monitorable_id')
                ->groupBy('monitorable_id');

            foreach ($config['where'] as $condition) {
                $query->where(...$condition);
            }

            $results = $query->get();

            foreach ($results as $result) {
                HistoricalAggregate::updateOrCreate([
                    'monitorable_id' => $result->monitorable_id,
                    'monitorable_type' => 'competitor',
                    'period_type' => $periodType,
                    'period_start' => $start,
                    'metric_type' => $metricType
                ], [
                    'period_end' => $end,
                    'metric_value' => $result->value,
                    'data_points' => $result->count
                ]);
            }
        }
    }

    protected function calculateDerivedMetrics(string $periodType, \DateTimeInterface $start, \DateTimeInterface $end): void
    {
        // Calculate share of voice percentages
        $totalMentions = HistoricalAggregate::where('period_type', $periodType)
            ->where('period_start', $start)
            ->where('metric_type', 'mention_count')
            ->sum('metric_value');

        if ($totalMentions > 0) {
            $competitors = Competitor::where('is_active', true)->pluck('id');

            foreach ($competitors as $competitorId) {
                $mentionCount = HistoricalAggregate::where('monitorable_id', $competitorId)
                    ->where('monitorable_type', 'competitor')
                    ->where('period_type', $periodType)
                    ->where('period_start', $start)
                    ->where('metric_type', 'mention_count')
                    ->value('metric_value') ?? 0;

                $sov = ($mentionCount / $totalMentions) * 100;

                HistoricalAggregate::updateOrCreate([
                    'monitorable_id' => $competitorId,
                    'monitorable_type' => 'competitor',
                    'period_type' => $periodType,
                    'period_start' => $start,
                    'metric_type' => 'share_of_voice'
                ], [
                    'period_end' => $end,
                    'metric_value' => $sov,
                    'data_points' => $mentionCount
                ]);
            }
        }
    }

    protected function getPeriodDuration(string $periodType): \DateInterval
    {
        return match ($periodType) {
            'hourly' => new \DateInterval('PT1H'),
            'daily' => new \DateInterval('P1D'),
            'weekly' => new \DateInterval('P1W'),
            'monthly' => new \DateInterval('P1M'),
            default => throw new \InvalidArgumentException("Invalid period type: $periodType")
        };
    }
}