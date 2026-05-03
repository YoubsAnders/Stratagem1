<?php

// app/Services/HistoricalDataAnalyzer.php

namespace App\Services;

use App\Models\HistoricalAggregate;

class HistoricalDataAnalyzer
{
    public function checkVolumeDrop($monitorable, float $threshold): bool
    {
        $change = $this->getPercentageChange(
            $monitorable,
            'volume_count',
            ['period_type' => 'daily', 'start' => now()->subDay()],
            ['period_type' => 'daily', 'start' => now()->subDays(2), 'end' => now()->subDay()]
        );

        return $change && $change <= -$threshold;
    }

    public function getPercentageChange(
        $monitorable,
        string $metricType,
        array $currentConditions,
        array $previousConditions
    ): ?float {
        $current = $this->getAggregateValue($monitorable, $metricType, $currentConditions);
        $previous = $this->getAggregateValue($monitorable, $metricType, $previousConditions);

        if ($current === null || $previous === null || $previous == 0) {
            return null;
        }

        return (($current - $previous) / $previous) * 100;
    }

    protected function getAggregateValue(
        $monitorable,
        string $metricType,
        array $conditions
    ): ?float {
        $query = HistoricalAggregate::where('monitorable_id', $monitorable->id)
            ->where('monitorable_type', $monitorable instanceof Keyword ? 'keyword' : 'competitor')
            ->where('metric_type', $metricType);

        if (isset($conditions['period_type'])) {
            $query->where('period_type', $conditions['period_type']);
        }

        if (isset($conditions['start'])) {
            $query->where('period_start', '>=', $conditions['start']);
        }

        if (isset($conditions['end'])) {
            $query->where('period_end', '<=', $conditions['end']);
        }

        return $query->orderBy('period_start', 'desc')
            ->value('metric_value');
    }
}