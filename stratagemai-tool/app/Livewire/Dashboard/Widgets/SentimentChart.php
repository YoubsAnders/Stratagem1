<?php

namespace App\Livewire\Dashboard\Widgets;

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\CapturedInformation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SentimentChart extends Component
{
    // Provide default structure
    public array $sentimentChart = [
        'positive' => 0,
        'neutral' => 0,
        'negative' => 0,
    ];

    public ?string $startDate = null;
    public ?string $endDate = null;
    public int|string|null $serviceId = null;

    public function mount(?string $startDate, ?string $endDate, ?int $serviceId = null): void
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->serviceId = $serviceId;
        $this->loadSentimentChart();
    }

    #[On('dateRangeUpdated')]
    public function updateDateRange(array $data): void
    {
        $this->startDate = $data['startDate'] ?? $this->startDate;
        $this->endDate = $data['endDate'] ?? $this->endDate;
        $this->serviceId = $data['serviceId'] ?? $this->serviceId;
        // This will trigger cache check/fetch and update property
        $this->loadSentimentChart();
    }

    /**
     * Base query builder for CapturedInformation with filters applied
     * Assumes index exists on (service_id, date_captured)
     */
    private function getBaseCapturedInformationQuery()
    {
        $query = CapturedInformation::query();

        if ($this->serviceId) {
            $query->where('service_id', $this->serviceId);
        }

        if ($this->startDate && $this->endDate) {
            try {
                $start = Carbon::parse($this->startDate)->startOfDay();
                $end = Carbon::parse($this->endDate)->endOfDay();
                // Ensure index (service_id, date_captured) is used
                $query->whereBetween('date_captured', [$start, $end]);
            } catch (\Exception $e) {
                \Log::error("SentimentChart: Invalid date range provided: {$e->getMessage()}", [
                    'startDate' => $this->startDate,
                    'endDate' => $this->endDate,
                    'exception' => $e,
                ]);
                // Fallback to ensure no results if dates are invalid
                $query->whereRaw('1=0');
            }
        } else {
            // If no dates, ensure no results or handle default range
            $query->whereRaw('1=0'); // Or set a default range
        }

        return $query;
    }

    /**
     * Load sentiment chart data, cache results for 10 minutes.
     * Uses efficient database-level aggregation.
     * Relies on indexes (service_id, date_captured) and (sentiment).
     */
    public function loadSentimentChart(): void
    {
        // Robust cache key generation
        $cacheKey = 'sentiment_chart_' . md5(
            ($this->startDate ?? '') . '_' .
                ($this->endDate ?? '') . '_' .
                ($this->serviceId ?? 'all')
        );

        // Cache for 10 minutes
        $sentimentCounts = Cache::remember($cacheKey, now()->addMinutes(10), function () {
            // Efficient database aggregation
            // Assumes indexes: (service_id, date_captured) and (sentiment)
            return $this->getBaseCapturedInformationQuery()
                ->select('sentiment', DB::raw('COUNT(*) as count'))
                ->whereNotNull('sentiment') // Only count records with sentiment
                ->groupBy('sentiment')      // Group by sentiment value
                ->pluck('count', 'sentiment') // Get associative array [sentiment => count]
                ->toArray(); // Ensure it's a plain array
        });

        // Ensure consistent structure with default 0 counts for missing sentiments
        $this->sentimentChart = [
            'positive' => (int) ($sentimentCounts['positive'] ?? 0),
            'neutral' => (int) ($sentimentCounts['neutral'] ?? 0),
            'negative' => (int) ($sentimentCounts['negative'] ?? 0),
        ];

        // Dispatch event with the updated data
        // Livewire's internal diffing will handle efficient updates.
        // The check against old data is redundant as Cache::remember provides the source.
        $this->dispatch('sentimentChartDataUpdated', $this->sentimentChart);
    }

    // Removed getOldSentimentChartDataFromCache as it's redundant

    public function render()
    {
        // Pass data to the view
        return view('livewire.dashboard.widgets.sentiment-chart', [
            'sentimentChart' => $this->sentimentChart,
        ]);
    }
}
