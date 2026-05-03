<?php

namespace App\Jobs;

use App\Models\AlertCondition;
use App\Models\CapturedInformation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;


class ProcessCapturedInformation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected CapturedInformation $capturedInformation;

    public $tries = 3;
    public $timeout = 300;

    /**
     * Create a new job instance.
     * The constructor should only receive the data the job needs to process (the model instance).
     * AI service dependencies are injected into the handle method.
     */
    public function __construct(CapturedInformation $capturedInformation)
    {
        $this->capturedInformation = $capturedInformation;
        $this->onQueue('ai-processing'); // Assign the job to a specific queue
    }

    /**
     * Execute the job.
     * Since AI data already comes with the captured information, we just need to
     * mark it as processed and check for alerts.
     */
    public function handle() {
        try {
            Log::info('Starting to process captured information.', ['id' => $this->capturedInformation->id]);

            // Mark the captured information as processed and save the changes to the database.
            $this->capturedInformation->is_processed = true;
            $this->capturedInformation->save();
            Log::info('Captured information saved and marked as processed.', ['id' => $this->capturedInformation->id]);

            // Check for Alerts
            $this->checkForAlerts();
            Log::info('Alert checking initiated for captured information.', ['id' => $this->capturedInformation->id]);
        } catch (\Exception $e) {
            Log::error("Failed to process captured information: " . $e->getMessage(), [
                'id' => $this->capturedInformation->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Checks if any alert conditions are met for the captured information.
     * This method now retrieves alert conditions associated with the monitorable entity
     * related to the captured information, as well as general conditions.
     *
     * @return void
     */
    protected function checkForAlerts()
    {
        $monitorable = $this->capturedInformation->monitorable; // Get the associated Keyword or Competitor

        $allConditions = collect();

        // 1. Get General Alert Conditions (not tied to any specific monitorable)
        $generalConditions = AlertCondition::whereDoesntHave('keywords')
            ->whereDoesntHave('competitors')
            ->get();
        $allConditions = $allConditions->merge($generalConditions);

        // 2. Get Alert Conditions specifically associated with this captured information's monitorable
        if ($monitorable) {
            $entitySpecificConditions = $monitorable->alertConditions()->get();
            $allConditions = $allConditions->merge($entitySpecificConditions);
        }

        // Ensure unique conditions if any overlap (though unlikely with this logic)
        $allConditions = $allConditions->unique('id');

        if ($allConditions->isEmpty()) {
            Log::debug('No active alert conditions found for captured information.', ['id' => $this->capturedInformation->id]);
            return;
        }

        foreach ($allConditions as $condition) {
            if ($this->shouldSkipDueToCooldown($condition)) {
                Log::debug('Alert condition on cooldown, skipping.', ['condition_id' => $condition->id]);
                continue;
            }

            if ($this->matchesCondition($condition)) {
                if ($this->isThresholdMet($condition)) {
                    Log::info('Alert condition met, dispatching notification.', ['condition_id' => $condition->id, 'captured_info_id' => $this->capturedInformation->id]);
                    dispatch(new SendAlertNotification(
                        $this->capturedInformation,
                        $condition
                    ));
                    $this->setCooldown($condition);
                }
            }
        }
    }

    protected function shouldSkipDueToCooldown(AlertCondition $condition): bool
    {
        if ($condition->cooldown_minutes <= 0) {
            return false;
        }
        $cooldownKey = "alert_cooldown:{$condition->id}";
        return Cache::has($cooldownKey);
    }

    protected function setCooldown(AlertCondition $condition): void
    {
        if ($condition->cooldown_minutes > 0) {
            $cooldownKey = "alert_cooldown:{$condition->id}";
            Cache::put($cooldownKey, true, now()->addMinutes($condition->cooldown_minutes));
            Log::debug('Alert cooldown set.', ['condition_id' => $condition->id, 'minutes' => $condition->cooldown_minutes]);
        }
    }

    protected function matchesCondition(AlertCondition $condition): bool
    {
        $condition->condition_parameters = is_string($condition->condition_parameters)
            ? json_decode($condition->condition_parameters, true)
            : $condition->condition_parameters;

        switch ($condition->condition_type) {
            case 'sentiment':
                return $this->checkSentimentCondition($condition);
            case 'entity':
                return $this->checkEntityCondition($condition);
            case 'topic':
                return $this->checkTopicCondition($condition);
            case 'keyword':
                return $this->checkKeywordCondition($condition);
            case 'combination':
                return $this->checkCombinationCondition($condition);
            case 'metadata':
                return $this->checkMetadataCondition($condition);
            default:
                Log::warning('Unknown alert condition type encountered.', ['condition_type' => $condition->condition_type, 'condition_id' => $condition->id]);
                return false;
        }
    }

    protected function checkSentimentCondition(AlertCondition $condition): bool
    {
        $parameters = $condition->condition_parameters;
        $currentSentiment = $this->capturedInformation->sentiment;
        $currentScore = $this->capturedInformation->sentiment_score;

        $sentimentThreshold = $parameters['sentiment_threshold'] ?? 0;
        $confidenceThreshold = $parameters['confidence_threshold'] ?? 0.0;

        if (abs($currentScore) < $confidenceThreshold) {
            return false;
        }

        if ($sentimentThreshold > 0) {
            return $currentSentiment === 'positive' && $currentScore >= $sentimentThreshold;
        } elseif ($sentimentThreshold < 0) {
            return $currentSentiment === 'negative' && $currentScore <= $sentimentThreshold;
        } else {
            return $currentSentiment === 'neutral';
        }
    }

    protected function checkEntityCondition(AlertCondition $condition): bool
    {
        $parameters = $condition->condition_parameters;
        $entities = $this->capturedInformation->key_entities ?? [];
        $targetEntities = $parameters['entities'] ?? [];

        if (empty($targetEntities)) {
            return false;
        }

        foreach ($entities as $entity) {
            foreach ($targetEntities as $targetEntity) {
                if (
                    strtolower($entity['entity']) === strtolower($targetEntity['name']) &&
                    strtoupper($entity['type']) === strtoupper($targetEntity['type'])
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function checkTopicCondition(AlertCondition $condition): bool
    {
        $parameters = $condition->condition_parameters;
        $tags = $this->capturedInformation->topic_tags ?? [];
        $targetTopics = $parameters['topics'] ?? [];

        if (empty($targetTopics)) {
            return false;
        }

        foreach ($tags as $tag) {
            foreach ($targetTopics as $targetTopic) {
                if (strtolower($tag) === strtolower($targetTopic)) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function checkKeywordCondition(AlertCondition $condition): bool
    {
        $parameters = $condition->condition_parameters;
        $keywords = $parameters['keywords'] ?? [];
        $matchType = $parameters['match_type'] ?? 'contains';
        $caseSensitive = $parameters['case_sensitive'] ?? false;

        if (empty($keywords)) {
            return false;
        }

        $content = $this->capturedInformation->summary;
        if (!$caseSensitive) {
            $content = strtolower($content);
        }

        foreach ($keywords as $keyword) {
            if (!$caseSensitive) {
                $keyword = strtolower($keyword);
            }

            switch ($matchType) {
                case 'exact':
                    if ($content === $keyword) {
                        return true;
                    }
                    break;
                case 'phrase':
                    if (strpos($content, $keyword) !== false) {
                        return true;
                    }
                    break;
                case 'contains':
                default:
                    if (stripos($content, $keyword) !== false) {
                        return true;
                    }
                    break;
            }
        }

        return false;
    }

    protected function checkCombinationCondition(AlertCondition $condition): bool
    {
        $parameters = $condition->condition_parameters;
        $conditions = $parameters['conditions'] ?? [];
        $operator = $parameters['logic_operator'] ?? 'AND';

        if (empty($conditions)) {
            return false;
        }

        $results = [];
        foreach ($conditions as $subCondition) {
            $results[] = $this->evaluateSubCondition($subCondition);
        }

        if (strtoupper($operator) === 'AND') {
            return !in_array(false, $results, true);
        } else {
            return in_array(true, $results, true);
        }
    }

    protected function evaluateSubCondition(array $subCondition): bool
    {
        $type = $subCondition['type'] ?? null;
        $params = $subCondition['parameters'] ?? [];

        $tempCondition = new AlertCondition();
        $tempCondition->condition_type = $type;
        $tempCondition->condition_parameters = $params;
        $tempCondition->setRelation('capturedInformation', $this->capturedInformation);

        return $this->matchesCondition($tempCondition);
    }

    protected function checkMetadataCondition(AlertCondition $condition): bool
    {
        $parameters = $condition->condition_parameters;
        $metadata = $this->capturedInformation->crawl_metadata ?? [];

        if (isset($parameters['content_type'])) {
            if ($this->capturedInformation->content_type !== $parameters['content_type']) {
                return false;
            }
        }

        if (isset($parameters['language'])) {
            if ($this->capturedInformation->language !== $parameters['language']) {
                return false;
            }
        }

        if (isset($parameters['engagement_threshold'])) {
            $engagement = $metadata['engagement_count'] ?? 0;
            if ($engagement < $parameters['engagement_threshold']) {
                return false;
            }
        }

        return true;
    }

    protected function isThresholdMet(AlertCondition $condition): bool
    {
        if (!$condition->threshold_type || $condition->threshold_value === null) {
            return true;
        }

        switch ($condition->threshold_type) {
            case 'occurrence':
                return $this->checkOccurrenceThreshold($condition);
            case 'percentage':
                return $this->checkPercentageThreshold($condition);
            case 'time_window':
                return $this->checkTimeWindowThreshold($condition);
            case 'sentiment_score':
                return $this->checkSentimentScoreThreshold($condition);
            case 'count':
                return $this->checkCountThreshold($condition);
            default:
                Log::warning('Unknown alert threshold type encountered.', ['threshold_type' => $condition->threshold_type, 'condition_id' => $condition->id]);
                return true;
        }
    }

    protected function checkOccurrenceThreshold(AlertCondition $condition): bool
    {
        $timeWindow = $condition->time_window_minutes ?? 60;
        $threshold = $condition->threshold_value;

        $count = CapturedInformation::where('monitorable_type', $this->capturedInformation->monitorable_type)
            ->where('monitorable_id', $this->capturedInformation->monitorable_id)
            ->where('date_captured', '>=', now()->subMinutes($timeWindow))
            ->where('is_processed', true)
            ->count();

        return $count >= $threshold;
    }

    protected function checkPercentageThreshold(AlertCondition $condition): bool
    {
        $timeWindow = $condition->time_window_minutes ?? 60;
        $threshold = $condition->threshold_value;
        $parameters = $condition->condition_parameters;

        $percentageType = $parameters['percentage_type'] ?? 'sentiment_match';

        $allCaptured = CapturedInformation::where('monitorable_type', $this->capturedInformation->monitorable_type)
            ->where('monitorable_id', $this->capturedInformation->monitorable_id)
            ->where('date_captured', '>=', now()->subMinutes($timeWindow))
            ->where('is_processed', true)
            ->get();

        if ($allCaptured->isEmpty()) {
            return false;
        }

        $totalCount = $allCaptured->count();
        $matchingCount = 0;

        switch ($percentageType) {
            case 'sentiment_match':
                $targetSentiment = $parameters['target_sentiment'] ?? 'negative';
                $matchingCount = $allCaptured->where('sentiment', $targetSentiment)->count();
                break;

            case 'sentiment_score':
                $scoreThreshold = $parameters['score_threshold'] ?? 0.5;
                $operator = $parameters['score_operator'] ?? '>=';

                foreach ($allCaptured as $item) {
                    $score = $item->sentiment_score ?? 0;
                    $matches = match ($operator) {
                        '>=' => $score >= $scoreThreshold,
                        '<=' => $score <= $scoreThreshold,
                        '>' => $score > $scoreThreshold,
                        '<' => $score < $scoreThreshold,
                        default => false
                    };
                    if ($matches) {
                        $matchingCount++;
                    }
                }
                break;

            case 'topic_match':
                $targetTopics = $parameters['target_topics'] ?? [];
                foreach ($allCaptured as $item) {
                    $itemTopics = $item->topic_tags ?? [];
                    if (collect($itemTopics)->map(fn($t) => strtolower($t))->intersect(collect($targetTopics)->map(fn($t) => strtolower($t)))->isNotEmpty()) {
                        $matchingCount++;
                    }
                }
                break;

            case 'entity_match':
                $targetEntities = $parameters['target_entities'] ?? [];
                foreach ($allCaptured as $item) {
                    $itemEntities = $item->key_entities ?? [];
                    if (collect($itemEntities)->map(fn($e) => strtolower($e['entity']))->intersect(collect($targetEntities)->map(fn($e) => strtolower($e['name'])))->isNotEmpty()) {
                        $matchingCount++;
                    }
                }
                break;

            case 'keyword_match':
                $keywords = $parameters['keywords'] ?? [];
                $caseSensitive = $parameters['case_sensitive'] ?? false;

                foreach ($allCaptured as $item) {
                    $content = $item->summary;
                    if (!$caseSensitive) {
                        $content = strtolower($content);
                    }

                    $hasMatchingKeyword = false;
                    foreach ($keywords as $keyword) {
                        if (!$caseSensitive) {
                            $keyword = strtolower($keyword);
                        }
                        if (strpos($content, $keyword) !== false) {
                            $hasMatchingKeyword = true;
                            break;
                        }
                    }
                    if ($hasMatchingKeyword) {
                        $matchingCount++;
                    }
                }
                break;

            case 'content_type':
                $targetContentType = $parameters['target_content_type'] ?? 'other';
                $matchingCount = $allCaptured->where('content_type', $targetContentType)->count();
                break;

            case 'language':
                $targetLanguage = $parameters['target_language'] ?? 'en';
                $matchingCount = $allCaptured->where('language', $targetLanguage)->count();
                break;

            case 'engagement':
                $engagementThreshold = $parameters['engagement_threshold'] ?? 100;
                foreach ($allCaptured as $item) {
                    $metadata = $item->crawl_metadata ?? [];
                    $engagement = $metadata['engagement_count'] ?? 0;
                    if ($engagement >= $engagementThreshold) {
                        $matchingCount++;
                    }
                }
                break;

            default:
                Log::warning('Unknown percentage type encountered.', ['percentage_type' => $percentageType, 'condition_id' => $condition->id]);
                return false;
        }

        $percentage = ($totalCount > 0) ? ($matchingCount / $totalCount) * 100 : 0;
        return $percentage >= $threshold;
    }

    protected function checkTimeWindowThreshold(AlertCondition $condition): bool
    {
        $timeWindow = $condition->time_window_minutes ?? 60;
        $threshold = $condition->threshold_value;

        $count = CapturedInformation::where('monitorable_type', $this->capturedInformation->monitorable_type)
            ->where('monitorable_id', $this->capturedInformation->monitorable_id)
            ->where('date_captured', '>=', now()->subMinutes($timeWindow))
            ->where('is_processed', true)
            ->count();

        return $count >= $threshold;
    }

    protected function checkSentimentScoreThreshold(AlertCondition $condition): bool
    {
        $threshold = $condition->threshold_value;
        $currentScore = $this->capturedInformation->sentiment_score;

        return $threshold >= 0 ? $currentScore >= $threshold : $currentScore <= $threshold;
    }

    protected function checkCountThreshold(AlertCondition $condition): bool
    {
        $timeWindow = $condition->time_window_minutes ?? 60;
        $threshold = $condition->threshold_value;

        $count = CapturedInformation::where('monitorable_type', $this->capturedInformation->monitorable_type)
            ->where('monitorable_id', $this->capturedInformation->monitorable_id)
            ->where('date_captured', '>=', now()->subMinutes($timeWindow))
            ->where('is_processed', true)
            ->count();

        return $count >= $threshold;
    }
}
