<?php

namespace App\Livewire\Dashboard\Widgets;

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\CapturedInformation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use App\Models\Competitor;

class CompetitorsChart extends Component
{
    public array $topCompetitors = [];
    public ?string $startDate = null;
    public ?string $endDate = null;
    public ?int $serviceId = null;

    public function mount(?string $startDate, ?string $endDate, ?int $serviceId = null): void
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->serviceId = $serviceId;
        $this->loadTopCompetitors();
    }

    #[On('dateRangeUpdated')]
    public function updateDateRange(array $data): void
    {
        $this->startDate = $data['startDate'] ?? $this->startDate;
        $this->endDate = $data['endDate'] ?? $this->endDate;
        $this->serviceId = $data['serviceId'] ?? $this->serviceId;
        $this->loadTopCompetitors();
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
                // Log the error for debugging.
                \Log::error("CompetitorsChart: Invalid date range provided: {$e->getMessage()}", [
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
     * Load top competitors with counts, cache results for 10 minutes
     * Relies on indexes (service_id, date_captured) and (monitorable_type, monitorable_id)
     */
    public function loadTopCompetitors(): void
    {
        // Robust cache key generation
        $cacheKey = 'competitors_chart_' . md5(
            ($this->startDate ?? '') . '_' .
                ($this->endDate ?? '') . '_' .
                ($this->serviceId ?? 'all')
        );

        // Cache for 10 minutes
        $data = Cache::remember($cacheKey, now()->addMinutes(10), function () {
            // 1. Get top competitor IDs and counts within the filtered CapturedInformation
            // Assumes indexes: (service_id, date_captured) and (monitorable_type, monitorable_id)
            $results = $this->getBaseCapturedInformationQuery()
                ->select(
                    'captured_information.monitorable_id as competitor_id',
                    DB::raw('COUNT(captured_information.id) as count') // COUNT is slightly more explicit than count
                )
                ->where('captured_information.monitorable_type', Competitor::class) // Filter for Competitor type
                ->groupBy('captured_information.monitorable_id') // Group by competitor ID (should be indexed)
                ->orderByDesc('count') // Order by count descending
                ->limit(5) // Limit to top 5
                ->get(); // Execute the first query

            // 2. Fetch names for the top competitor IDs
            // This is a small, efficient query on the competitors table
            $competitorIds = $results->pluck('competitor_id')->toArray();
            if (empty($competitorIds)) {
                return []; // No competitors found, return empty array
            }

            $competitorNames = Competitor::whereIn('id', $competitorIds)
                ->pluck('name', 'id') // Pluck name keyed by id for easy lookup
                ->toArray();

            // 3. Map results to include competitor names
            return $results->map(function ($item) use ($competitorNames) {
                return [
                    'name' => $competitorNames[$item->competitor_id] ?? __('admin.unknown_competitor'),
                    'count' => (int) $item->count, // Ensure integer type
                ];
            })->toArray(); // Convert final collection to array for caching
        });

        // Only update property if data has changed to minimize Livewire diffs
        if ($data !== $this->topCompetitors) {
            $this->topCompetitors = $data;
            // Dispatch event if other components need this data
            $this->dispatch('competitorsChartDataUpdated', $this->topCompetitors);
        }
        // If data is the same, Livewire won't send updates.
    }

    public function render()
    {
        // Pass data to the view
        return view('livewire.dashboard.widgets.competitors-chart', [
            'topCompetitors' => $this->topCompetitors,
        ]);
    }
}
