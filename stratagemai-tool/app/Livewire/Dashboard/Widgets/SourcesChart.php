<?php

namespace App\Livewire\Dashboard\Widgets;

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\CapturedInformation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SourcesChart extends Component
{
    public array $topSources = [];
    public ?string $startDate = null;
    public ?string $endDate = null;
    public ?int $serviceId = null; // Keep as ?int, Eloquent handles it well

    public function mount(?string $startDate, ?string $endDate, ?int $serviceId = null): void
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->serviceId = $serviceId;
        $this->loadTopSources();
    }

    #[On('dateRangeUpdated')]
    public function updateDateRange(array $data): void
    {
        $this->startDate = $data['startDate'] ?? $this->startDate;
        $this->endDate = $data['endDate'] ?? $this->endDate;
        $this->serviceId = $data['serviceId'] ?? $this->serviceId;
        // This will trigger the cache check/fetch
        $this->loadTopSources();
    }

    /**
     * Base query builder for CapturedInformation with filters applied
     * Assumes indexes exist on (service_id, date_captured) and (source)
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
                \Log::error("SourcesChart: Invalid date range provided: {$e->getMessage()}", [
                    'startDate' => $this->startDate,
                    'endDate' => $this->endDate,
                    'exception' => $e,
                ]);
                // Fallback to ensure no results if dates are invalid
                $query->whereRaw('1=0');
            }
        } else {
            // If no dates provided, ensure no results or handle a default range
            $query->whereRaw('1=0'); // Or set a default range like last 30 days
        }

        return $query;
    }

    /**
     * Load top sources data with caching
     * Relies on indexes (service_id, date_captured) and (source)
     * Optionally, a composite index (service_id, date_captured, source) can be highly beneficial.
     */
    public function loadTopSources(): void
    {
        // Robust cache key generation
        $cacheKey = 'sources_chart_' . md5(
            ($this->startDate ?? '') . '_' .
                ($this->endDate ?? '') . '_' .
                ($this->serviceId ?? 'all')
        );

        // Cache for 10 minutes
        $data = Cache::remember($cacheKey, now()->addMinutes(10), function () {
            // Efficient database aggregation
            // Assumes indexes: (service_id, date_captured) and (source)
            // Optional index for best performance: (service_id, date_captured, source)
            return $this->getBaseCapturedInformationQuery()
                ->select('source', DB::raw('COUNT(*) as count')) // COUNT is slightly more explicit
                ->whereNotNull('source') // Potentially add this if you want to exclude NULL sources
                ->groupBy('source')      // Group by source (ensure index exists)
                ->orderByDesc('count')   // Order by count descending
                ->limit(5)               // Limit to top 5 sources
                ->get()                  // Execute query
                ->map(function ($item) { // Optional: Ensure integer type for count
                    return [
                        'source' => $item->source,
                        'count' => (int) $item->count
                    ];
                })
                ->toArray(); // Convert to simple array for caching/transfer
        });

        // Only update property if data has changed to minimize Livewire diffs
        if ($data !== $this->topSources) {
            $this->topSources = $data;
            // Dispatch event if other components need this data
            $this->dispatch('sourcesChartDataUpdated', $this->topSources);
        }
        // If data is the same, Livewire won't send updates, saving bandwidth.
    }

    public function render()
    {
        // Pass data to the view
        return view('livewire.dashboard.widgets.sources-chart', [
            'topSources' => $this->topSources,
        ]);
    }
}
