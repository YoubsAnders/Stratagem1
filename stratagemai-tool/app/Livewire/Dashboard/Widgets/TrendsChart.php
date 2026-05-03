<?php

namespace App\Livewire\Dashboard\Widgets;

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\CapturedInformation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class TrendsChart extends Component
{
    public array $captureTrends = [];
    public ?string $startDate = null;
    public ?string $endDate = null;
    public ?int $serviceId = null;

    public function mount(?string $startDate, ?string $endDate, ?int $serviceId = null): void
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->serviceId = $serviceId;
        $this->loadCaptureTrends();
    }

    #[On('dateRangeUpdated')]
    public function updateDateRange(array $data): void
    {
        $this->startDate = $data['startDate'] ?? $this->startDate;
        $this->endDate = $data['endDate'] ?? $this->endDate;
        $this->serviceId = $data['serviceId'] ?? $this->serviceId;
        $this->loadCaptureTrends(); // This will trigger the cache check/fetch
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
                // Ensure the index (service_id, date_captured) is used
                $query->whereBetween('date_captured', [$start, $end]);
            } catch (\Exception $e) {
                \Log::error("TrendsChart: Invalid date range provided: {$e->getMessage()}", [
                    'startDate' => $this->startDate,
                    'endDate' => $this->endDate,
                    'exception' => $e,
                ]);
                // Ensure no results if dates are invalid
                $query->whereRaw('1=0');
            }
        } else {
            // If no dates, ensure no results or handle default range if needed
            $query->whereRaw('1=0'); // Or set a default range
        }

        return $query;
    }

    /**
     * Load capture trends data grouped by date, with caching
     * Relies on index (service_id, date_captured) for performance
     */
    public function loadCaptureTrends(): void
    {
        // Robust cache key generation
        $cacheKey = 'trends_chart_' . md5(
            ($this->startDate ?? '') . '_' .
                ($this->endDate ?? '') . '_' .
                ($this->serviceId ?? 'all')
        );

        // Cache for 10 minutes
        $data = Cache::remember($cacheKey, now()->addMinutes(10), function () {
            // Ensure the query uses the index effectively
            return $this->getBaseCapturedInformationQuery()
                ->select(
                    // Extract date part for grouping (CAST or DB specific function)
                    // Ensure index is used; CAST is generally standard
                    DB::raw('CAST(date_captured AS DATE) as date'),
                    DB::raw('COUNT(*) as count')
                )
                ->groupBy('date') // Group by the extracted date
                ->orderBy('date') // Order by date for chart
                ->get() // Execute query
                ->map(function ($item) {
                    // Format date for frontend charting library
                    return [
                        'date' => Carbon::parse($item->date)->format('D, M d'), // e.g., "Mon, Jan 01"
                        'count' => (int) $item->count, // Ensure integer
                    ];
                })
                ->toArray(); // Convert to simple array for caching/transfer
        });

        // Only update property if data has changed to minimize Livewire diffs
        if ($data !== $this->captureTrends) {
            $this->captureTrends = $data;
            // Dispatch event if other components need this data
            $this->dispatch('trendsChartDataUpdated', $this->captureTrends);
        }
        // If data is the same, Livewire won't send updates, saving bandwidth.
    }

    // Optional: Method to set date range, if used directly by the component
    // public function setDateRangeByPeriod(int $period): void
    // {
    //     $this->endDate = Carbon::today()->format('Y-m-d');
    //     $this->startDate = Carbon::today()->subDays($period - 1)->format('Y-m-d');
    //     $this->loadCaptureTrends();
    // }

    public function render()
    {
        // Pass data to the view
        return view('livewire.dashboard.widgets.trends-chart', [
            'captureTrends' => $this->captureTrends,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
        ]);
    }
}
