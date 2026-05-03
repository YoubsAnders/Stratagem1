<?php

// app/Services/AlertConditionChecker.php

namespace App\Services;

use App\Models\AlertCondition;
use App\Models\CapturedInformation;
use App\Models\HistoricalAggregate;

class AlertConditionChecker
{
    public function __construct(
        protected HistoricalDataAnalyzer $historicalAnalyzer
    ) {}

    public function checkConditions(CapturedInformation $capturedInfo): array
    {
        $monitorable = $capturedInfo->monitorable;
        $triggeredAlerts = [];

        if (!$monitorable || !$monitorable->alert_on_capture) {
            return $triggeredAlerts;
        }

        $conditions = $monitorable->alert_conditions
            ? json_decode($monitorable->alert_conditions, true)
            : [];

        foreach ($conditions as $condition) {
            if ($this->checkCondition($condition, $capturedInfo)) {
                $triggeredAlerts[] = $condition['id'];
            }
        }

        return $triggeredAlerts;
    }

    protected function checkCondition(array $condition, CapturedInformation $capturedInfo): bool
    {
        $conditionDef = AlertCondition::find($condition['id']);
        if (!$conditionDef) return false;

        return match ($conditionDef->name) {
            'new_results' => true,
            'high_relevance' => $this->checkRelevance($capturedInfo, $conditionDef->default_threshold),
            'exact_match' => $this->checkExactMatch($capturedInfo, $capturedInfo->monitorable),
            'volume_threshold' => $this->checkVolumeThreshold($capturedInfo->monitorable, $conditionDef->default_threshold),
            'volume_drop' => $this->historicalAnalyzer->checkVolumeDrop(
                $capturedInfo->monitorable,
                $conditionDef->default_threshold
            ),
            // ... other conditions
            default => false,
        };
    }

    // ... individual condition check methods
}