<?php

namespace App\Livewire\Admin\Reports;

use Livewire\Component;
use App\Models\Report;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class ReportViewer extends Component
{
    use AuthorizesRequests;

    public $reportId;
    public $report = null;
    public $content = null;
    public $isLoading = false;
    public $error = null;

    protected $listeners = ['loadReport' => 'load'];

    public function load($reportId)
    {
        $this->resetState();
        $this->reportId = $reportId;
        $this->isLoading = true;

        try {
            $this->report = Report::findOrFail($this->reportId);
            $this->authorize('view', $this->report);

            // Load content based on format
            $this->loadContent();
        } catch (\Exception $e) {
            $this->error = $e->getMessage();
            $this->report = null;
        } finally {
            $this->isLoading = false;
        }
    }

    protected function loadContent()
    {
        switch ($this->report->format) {
            case 'pdf':
                $this->content = Storage::url($this->report->file_path);
                break;

            case 'json':
                $this->content = $this->report->data;
                break;

            case 'csv':
            case 'excel':
                $this->content = $this->report->data ?? $this->parseFileContent();
                break;

            default:
                $this->content = $this->report->data;
        }
    }

    protected function parseFileContent()
    {
        if (!Storage::exists($this->report->file_path)) {
            return null;
        }

        $content = Storage::get($this->report->file_path);

        if ($this->report->format === 'csv') {
            return array_map('str_getcsv', explode("\n", $content));
        }

        return $content;
    }

    public function downloadReport()
    {
        $this->authorize('report.export', $this->report);

        if (!Storage::exists($this->report->file_path)) {
            $this->error = 'Report file not found';
            return;
        }

        return Storage::download($this->report->file_path);
    }

    protected function resetState()
    {
        $this->report = null;
        $this->content = null;
        $this->error = null;
        $this->isLoading = false;
    }

    public function render()
    {
        return view('livewire.admin.reports.report-viewer');
    }
}
