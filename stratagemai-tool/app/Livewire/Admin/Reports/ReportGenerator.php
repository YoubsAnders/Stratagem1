<?php

namespace App\Livewire\Admin\Reports;

use App\Models\Report;
use Livewire\Component;
use App\Jobs\GenerateReportJob;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class ReportGenerator extends Component
{
    use AuthorizesRequests;

    public $showModal = false;
    public $title = '';
    public $description = '';
    public $type = 'executive_summary';
    public $format = 'pdf';
    public $periodStart;
    public $periodEnd;
    public $includeFilters = true;
    public $scheduleReport = false;
    public $scheduleDate;
    public $scheduleTime;
    public $scheduleFrequency = 'once';

    protected $listeners = [
        'openReportModal' => 'openModal',
        'closeModal' => 'closeModal',
    ];

    protected $rules = [
        'title' => 'required|string|max:255',
        'type' => 'required|in:executive_summary,competitive_analysis,sentiment_analysis,trend_analysis,keyword_performance',
        'format' => 'required|in:pdf,csv,excel,json',
        'periodStart' => 'required|date',
        'periodEnd' => 'required|date|after_or_equal:periodStart',
        'scheduleFrequency' => 'required_if:scheduleReport,true',
        'scheduleDate' => 'required_if:scheduleReport,true|date|after_or_equal:today',
        'scheduleTime' => 'required_if:scheduleReport,true',
    ];

    public function mount()
    {
        $this->periodEnd = now()->format('Y-m-d');
        $this->periodStart = now()->subDays(30)->format('Y-m-d');
        $this->scheduleDate = now()->addDay()->format('Y-m-d');
        $this->scheduleTime = '09:00';
    }

    public function openModal($data = null)
    {
        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->reset(['title', 'description', 'scheduleReport']);
    }


    public function generate()
    {

        $this->authorize('report.create');
        
        $this->validate();

        // Prepare parameters array
        $parameters = $this->includeFilters ? [
            'search' => request('search', ''),
            'typeFilter' => request('typeFilter', ''),
            'statusFilter' => request('statusFilter', ''),
        ] : null;

        try {
            // Create the report
            $report = Report::create([
                'title' => $this->title,
                'description' => $this->description,
                'type' => $this->type,
                'format' => $this->format,
                'period_start' => $this->periodStart,
                'period_end' => $this->periodEnd,
                'parameters' => $parameters ? json_encode($parameters) : null, // Convert array to JSON string
                'scheduled_at' => $this->scheduleReport
                    ? "{$this->scheduleDate} {$this->scheduleTime}:00"
                    : null,
                'user_id' => Auth::id(),
            ]);

            if (!$this->scheduleReport) {
                dispatch(new GenerateReportJob($report));
            }

            $this->dispatch('report-created', reportId: $report->id);
            $this->closeModal();

            // Reset form fields
            $this->resetExcept(['type', 'format', 'periodStart', 'periodEnd']);

            $this->dispatch('showToast', message: __('admin.report_generation_started'), type: 'success');
        } catch (\Exception $e) {
            $this->addError('creation', __('admin.report_creation_failed', ['error' => $e->getMessage()]));
            $this->dispatch('showToast', message: __('admin.something_went_wrong', ['error' => $e->getMessage()]), type: 'info');
            return;
        }
     
    }

    public function render()
    {
        return view('livewire.admin.reports.report-generator');
    }
}