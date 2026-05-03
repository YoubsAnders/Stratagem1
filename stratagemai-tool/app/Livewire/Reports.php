<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('components.layouts.app')]
class Reports extends Component
{
    use WithPagination;

    public $search = '';
    public $typeFilter = '';
    public $dateRange = '30';
    public $statusFilter = '';
    public $sortBy = 'created_at';
    public $sortDirection = 'desc';

    protected $paginationTheme = 'bootstrap';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingTypeFilter()
    {
        $this->resetPage();
    }

    public function updatingDateRange()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function sortBy($field)
    {
        if ($this->sortBy === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function generateReport()
    {
        // Logic to generate a new report
        session()->flash('message', __('reports.generation_started'));
    }

    public function exportAll()
    {
        // Logic to export all reports
        session()->flash('message', __('reports.export_started'));
    }

    public function scheduleReport()
    {
        // Logic to schedule a report
        session()->flash('message', __('reports.scheduling_coming_soon'));
    }

    public function viewReport($reportId)
    {
        // Logic to view a specific report
        session()->flash('message', __('reports.viewing_report', ['id' => $reportId]));
    }

    public function downloadReport($reportId)
    {
        // Logic to download a specific report
        session()->flash('message', __('reports.downloading_report', ['id' => $reportId]));
    }

    public function shareReport($reportId)
    {
        // Logic to share a specific report
        session()->flash('message', __('reports.sharing_report', ['id' => $reportId]));
    }

    public function deleteReport($reportId)
    {
        // Logic to delete a specific report
        session()->flash('message', __('reports.deleted_successfully', ['id' => $reportId]));
    }

    public function resetFilters()
    {
        $this->search = '';
        $this->typeFilter = '';
        $this->statusFilter = '';
        $this->dateRange = '30';
        $this->resetPage();
    }

    #[Title('Reports Management')]
    public function render()
    {
        // Mock data for demonstration
        $reports = collect([
            (object) [
                'id' => 1,
                'title' => 'Competitive Analysis Q4 2024',
                'description' => 'Comprehensive analysis of competitor activities and market positioning',
                'type' => 'competitive_analysis',
                'status' => 'completed',
                'period_start' => now()->subDays(90),
                'period_end' => now(),
                'created_at' => now()->subDays(5),
            ],
            (object) [
                'id' => 2,
                'title' => 'Keyword Performance Report',
                'description' => 'Analysis of keyword tracking and performance metrics',
                'type' => 'keyword_performance',
                'status' => 'processing',
                'period_start' => now()->subDays(30),
                'period_end' => now(),
                'created_at' => now()->subDays(2),
            ],
            (object) [
                'id' => 3,
                'title' => 'Sentiment Analysis Summary',
                'description' => 'Overview of sentiment trends across all monitored content',
                'type' => 'sentiment_analysis',
                'status' => 'completed',
                'period_start' => now()->subDays(7),
                'period_end' => now(),
                'created_at' => now()->subDay(),
            ],
        ]);

        // Apply filters
        if ($this->search) {
            $reports = $reports->filter(function ($report) {
                return stripos($report->title, $this->search) !== false ||
                       stripos($report->description, $this->search) !== false;
            });
        }

        if ($this->typeFilter) {
            $reports = $reports->filter(function ($report) {
                return $report->type === $this->typeFilter;
            });
        }

        if ($this->statusFilter) {
            $reports = $reports->filter(function ($report) {
                return $report->status === $this->statusFilter;
            });
        }

        // Mock pagination
        $reports = new \Illuminate\Pagination\LengthAwarePaginator(
            $reports->forPage(1, 10),
            $reports->count(),
            10,
            1,
            ['path' => request()->url()]
        );

        $stats = [
            'total_reports' => 25,
            'data_points' => 1450,
            'scheduled_reports' => 5,
            'downloads' => 12,
        ];

        $breadcrumbs = [
            ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard')],
            ['label' => __('app.breadcrumb.reports')],
        ];

        return view('livewire.reports', [
            'reports' => $reports,
            'stats' => $stats,
            'breadcrumbs' => $breadcrumbs,
        ]);
    }
}
