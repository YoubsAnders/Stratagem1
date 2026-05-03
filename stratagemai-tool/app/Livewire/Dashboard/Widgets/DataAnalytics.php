<?php

namespace App\Livewire\Dashboard\Widgets;

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\CapturedInformation;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DataAnalytics extends Component
{
    public $startDate;
    public $endDate;
    public $serviceId;

    public $sentimentChart = [];
    public $topSources = [];
    public $captureTrends = [];
    public $topKeywords = [];
    public $topCompetitors = [];

    // Add this property to manage the active tab state
    public $activeTab = 'trends'; // Default active tab

    public function mount($startDate, $endDate, $serviceId)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->serviceId = $serviceId;
        $this->loadAnalyticsData();
    }

    #[On('dateRangeUpdated')]
    public function updateDateRange($data)
    {
        $this->startDate = $data['startDate'];
        $this->endDate = $data['endDate'];
        $this->serviceId = $data['serviceId'];
        $this->loadAnalyticsData();
    }

    private function getBaseCapturedInformationQuery()
    {
        $query = CapturedInformation::query();

        if ($this->serviceId) {
            $query->where('service_id', $this->serviceId);
        }

        // Apply date filter
        if ($this->startDate && $this->endDate) {
            $query->whereBetween('date_captured', [
                Carbon::parse($this->startDate)->startOfDay(),
                Carbon::parse($this->endDate)->endOfDay()
            ]);
        }
        return $query;
    }

    private function loadAnalyticsData()
    {
        $this->loadSentimentChart();
        $this->loadTopSources();
        $this->loadCaptureTrends();
        $this->loadTopKeywords();
        $this->loadTopCompetitors();

        // Dispatch an event so the JS on the client side can update the charts
        $this->dispatch('analyticsDataRefreshed', [
            'captureTrends' => $this->captureTrends,
            'sentimentChart' => $this->sentimentChart,
            'topSources' => $this->topSources,
            'topKeywords' => $this->topKeywords,
            'topCompetitors' => $this->topCompetitors,
            // Include activeTab in the dispatched data for JavaScript
            'activeTab' => $this->activeTab,
        ]);
    }

    private function loadSentimentChart()
    {
        $sentimentData = $this->getBaseCapturedInformationQuery()
            ->select('sentiment', DB::raw('count(*) as count'))
            ->whereNotNull('sentiment')
            ->groupBy('sentiment')
            ->get();

        $this->sentimentChart = [
            'positive' => $sentimentData->where('sentiment', 'positive')->first()->count ?? 0,
            'negative' => $sentimentData->where('sentiment', 'negative')->first()->count ?? 0,
            'neutral' => $sentimentData->where('sentiment', 'neutral')->first()->count ?? 0,
        ];
    }

    private function loadTopSources()
    {
        $this->topSources = $this->getBaseCapturedInformationQuery()
            ->select('source', DB::raw('count(*) as count'))
            ->groupBy('source')
            ->orderByDesc('count')
            ->limit(5)
            ->get()
            ->toArray();
    }

    public function loadCaptureTrends()
    {
        $this->captureTrends = $this->getBaseCapturedInformationQuery()
            ->select(
                DB::raw('DATE(date_captured) as date'),
                DB::raw('count(*) as count')
            )
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(function ($item) {
                return [
                    'date' => Carbon::parse($item->date)->format('D, M d'),
                    'count' => $item->count
                ];
            })->toArray();
    }

    private function loadTopKeywords()
    {
        $this->topKeywords = $this->getBaseCapturedInformationQuery()
            ->select(
                DB::raw('keywords.phrase as name'),
                DB::raw('count(captured_information.id) as count')
            )
            ->join('keywords', function ($join) {
                $join->on('captured_information.monitorable_id', '=', 'keywords.id')
                    ->where('captured_information.monitorable_type', '=', 'App\\Models\\Keyword');
            })
            ->groupBy('keywords.phrase')
            ->orderByDesc('count')
            ->limit(5)
            ->get()
            ->toArray();
    }

    private function loadTopCompetitors()
    {
        $this->topCompetitors = $this->getBaseCapturedInformationQuery()
            ->select(
                DB::raw('competitors.name as name'),
                DB::raw('count(captured_information.id) as count')
            )
            ->join('competitors', function ($join) {
                $join->on('captured_information.monitorable_id', '=', 'competitors.id')
                    ->where('captured_information.monitorable_type', '=', 'App\\Models\\Competitor');
            })
            ->groupBy('competitors.name')
            ->orderByDesc('count')
            ->limit(5)
            ->get()
            ->toArray();
    }

    public function setDateRangeByPeriod($period)
    {
        $this->endDate = Carbon::today()->format('Y-m-d');
        $this->startDate = Carbon::today()->subDays($period - 1)->format('Y-m-d');
        $this->loadAnalyticsData();
        // Propagate the date change back to the parent Dashboard component if needed
        $this->dispatch('dateRangeUpdated', [
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'serviceId' => $this->serviceId,
        ]);
    }

    // New method to set the active tab from the frontend
    public function setActiveTab($tabId)
    {
        $this->activeTab = $tabId;
        // No need to reload all data unless tab change implies data change
        // For now, it just updates the UI state
        $this->dispatch('tabChanged', ['activeTab' => $this->activeTab]);
    }

    // Livewire hook: called after each render
    public function rendered()
    {
        $this->dispatch('tabInitialized', ['activeTab' => $this->activeTab]);
    }

    public function render()
    {
        return view('livewire.dashboard.widgets.data-analytics');
    }
}
