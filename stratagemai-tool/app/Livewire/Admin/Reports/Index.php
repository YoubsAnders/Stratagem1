<?php

namespace App\Livewire\Admin\Reports;

use App\Models\Report;
use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use App\Exports\ReportExport; // Ensure ReportExport is capable of FromQuery or handles large collections
use Livewire\Attributes\Title;
use Barryvdh\DomPDF\Facade\Pdf;
use Livewire\Attributes\Layout;
use App\Models\CapturedInformation;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB; // Added for DB::raw and direct DB queries
use Carbon\Carbon; // Ensure Carbon is used for date handling
use App\Models\Service; // Added for getServicesProperty
use App\Models\User; // Added for User model
use Illuminate\Support\Str; // Added for Str helper

class Index extends Component
{
    use WithPagination, AuthorizesRequests;

    protected $paginationTheme = 'bootstrap';

    // Filters
    public $search = '';
    public $typeFilter = '';
    public $statusFilter = '';
    public $serviceFilter = '';
    public $dateRange = '30';
    public $sortBy = 'created_at';
    public $sortDirection = 'desc';

    // Report generation form
    public $generatingReport = false;
    public $reportTitle = '';
    public $reportDescription = '';
    public $reportType = 'executive_summary';
    public $reportFormat = 'pdf';
    public $reportStartDate;
    public $reportEndDate;
    public $includeFilters = true;
    public $scheduleReport = false;
    public $scheduleFrequency = 'weekly';
    public $scheduleDate;

    protected $queryString = [
        'search' => ['except' => ''],
        'typeFilter' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'serviceFilter' => ['except' => ''],
        'dateRange' => ['except' => '30'],
        'sortBy' => ['except' => 'created_at'],
        'sortDirection' => ['except' => 'desc'],
    ];

    protected $listeners = [
        'refreshReports' => '$refresh',
        'report-created' => '$refresh',
        'reportExported' => 'exportAll',
        'reportDownloaded' => 'downloadReport',
        'reportShared' => 'shareReport', // Assuming shareReport method exists elsewhere
        'reportDeleted' => 'deleteReport',
        'reportGenerated' => 'viewReport',
    ];

    public function mount()
    {
        $this->authorize('report.view');
        $this->reportEndDate = now()->format('Y-m-d');
        $this->reportStartDate = now()->subDays(30)->format('Y-m-d');
        $this->scheduleDate = now()->addDay()->format('Y-m-d');
    }

    /**
     * Apply filters and reset pagination
     */
    public function applyFilters()
    {
        $this->resetPage();
    }

    /**
     * Reset all filters
     */
    public function resetFilters()
    {
        $this->search = '';
        $this->typeFilter = '';
        $this->statusFilter = '';
        $this->dateRange = '30';
        $this->sortBy = 'created_at';
        $this->sortDirection = 'desc';
        $this->serviceFilter = ''; // Also reset service filter
        $this->resetPage();
    }

    // Auto-reset page when filters update
    public function updatingSearch()
    {
        $this->resetPage();
    }
    public function updatingTypeFilter()
    {
        $this->resetPage();
    }
    public function updatingStatusFilter()
    {
        $this->resetPage();
    }
    public function updatingDateRange()
    {
        $this->resetPage();
    }

    public function updatingServiceFilter()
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

    /**
     * Generate report
     */
    public function generateReport()
    {
        $this->authorize('report.create');

        $this->validate([
            'reportTitle' => 'required|string|max:255',
            'reportType' => 'required|in:competitive_analysis,keyword_performance,sentiment_analysis,trend_analysis,executive_summary',
            'reportFormat' => 'required|in:pdf,csv,excel,json',
            'reportStartDate' => 'required|date',
            'reportEndDate' => 'required|date|after_or_equal:reportStartDate',
        ]);

        $report = Report::create([
            'title' => $this->reportTitle,
            'description' => $this->reportDescription,
            'type' => $this->reportType,
            'status' => 'pending',
            'format' => $this->reportFormat,
            'parameters' => $this->includeFilters ? [
                'search' => $this->search,
                'typeFilter' => $this->typeFilter,
                'statusFilter' => $this->statusFilter,
                'dateRange' => $this->dateRange,
                'serviceFilter' => $this->serviceFilter, // Include service filter in parameters
            ] : null,
            'period_start' => $this->reportStartDate,
            'period_end' => $this->reportEndDate,
            'scheduled_at' => $this->scheduleReport ? $this->scheduleDate : null,
            'user_id' => auth()->id(),
            'service_id' => auth()->user()->service_id,
        ]);

        if (!$this->scheduleReport) {
            // Dispatch job to handle report generation in the background
            // This is crucial for large datasets to prevent timeouts.
            dispatch(function () use ($report) {
                $this->generateReportData($report);
            })->afterResponse();
        }

        $this->reset(['generatingReport', 'reportTitle', 'reportDescription', 'reportType', 'reportFormat', 'reportStartDate', 'reportEndDate', 'includeFilters', 'scheduleReport', 'scheduleFrequency', 'scheduleDate']);
        $this->dispatch(
            'showToast',
            message: $this->scheduleReport ? 'Report scheduled successfully' : 'Report generation started',
            type: 'success'
        );
        $this->dispatch('close-modal', id: 'generateReportModal');
    }

    /**
     * Process report data asynchronously
     * This method should ideally be in a dedicated Job class for robustness.
     */
    protected function generateReportData(Report $report)
    {
        try {
            $report->update(['status' => 'processing']);

            // Build the base query for CapturedInformation based on report parameters
            $query = CapturedInformation::query()
                ->whereBetween('date_captured', [$report->period_start, $report->period_end]);

            if ($report->parameters) {
                if (!empty($report->parameters['search'])) {
                    $query->where(function ($q) use ($report) {
                        $q->where('summary', 'like', '%' . $report->parameters['search'] . '%')
                            ->orWhere('title', 'like', '%' . $report->parameters['search'] . '%');
                    });
                }

                if (!empty($report->parameters['typeFilter'])) {
                    $query->where('content_type', $report->parameters['typeFilter']);
                }

                if (isset($report->parameters['statusFilter']) && $report->parameters['statusFilter'] !== '') {
                    $query->where('is_processed', $report->parameters['statusFilter'] === 'processed');
                }

                if (!empty($report->parameters['serviceFilter'])) {
                    $query->where('service_id', $report->parameters['serviceFilter']);
                } else {
                    // If no service filter, apply the user's service_id unless super admin
                    $user = User::find($report->user_id); // Re-fetch user if needed in Job
                    if ($user && !$user->hasRole('Super Admin')) {
                        $query->where('service_id', $user->service_id);
                    }
                }
            } else {
                // If includeFilters is false, still apply user's service_id if not super admin
                $user = User::find($report->user_id);
                if ($user && !$user->hasRole('Super Admin')) {
                    $query->where('service_id', $user->service_id);
                }
            }

            // Pass the query builder to the formatter
            $reportData = $this->formatReportData($report->type, $query);
            $filePath = $this->generateReportFile($report, $reportData, $query); // Pass query for Excel export

            $report->update([
                'file_path' => $filePath,
                'status' => 'completed',
                'completed_at' => now(),
                // 'data' field is removed for large reports to save DB space
                // Only store aggregated data or metadata, not raw report content
                'data' => ($report->type === 'executive_summary') ? $reportData : null,
            ]);

            $this->dispatch('refreshReports');
            $this->dispatch('showToast', message: __('admin.report_generated_success'), type: 'success');
        } catch (\Exception $e) {
            $report->update([
                'status' => 'failed',
                'data' => ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()], // Store trace for debugging
            ]);
            logger()->error('Report generation failed for Report ID ' . $report->id . ': ' . $e->getMessage(), ['exception' => $e]);
            $this->dispatch('showToast', message: 'Report generation failed: ' . $e->getMessage(), type: 'danger');
        }
    }

    /**
     * Format data based on report type.
     * This now receives a Query Builder instance.
     */
    protected function formatReportData(string $type, $queryBuilder)
    {
        switch ($type) {
            case 'competitive_analysis':
                // For detailed reports, you might need to fetch data in chunks or use a dedicated export.
                // For demonstration, we'll limit to a reasonable number or aggregate.
                return $this->formatCompetitiveAnalysis($queryBuilder);
            case 'keyword_performance':
                return $this->formatKeywordPerformance($queryBuilder);
            case 'sentiment_analysis':
                return $this->formatSentimentAnalysis($queryBuilder);
            case 'trend_analysis':
                return $this->formatTrendAnalysis($queryBuilder);
            default: // executive_summary
                return $this->formatExecutiveSummary($queryBuilder);
        }
    }

    /**
     * Optimized Executive Summary formatting using database aggregations.
     */
    protected function formatExecutiveSummary($queryBuilder)
    {
        // Clone the query builder for each aggregation to avoid interference
        $totalItems = (clone $queryBuilder)->count();

        $bySentiment = (clone $queryBuilder)
            ->select('sentiment', DB::raw('count(*) as count'))
            ->groupBy('sentiment')
            ->pluck('count', 'sentiment')
            ->toArray();

        $byContentType = (clone $queryBuilder)
            ->select('content_type', DB::raw('count(*) as count'))
            ->groupBy('content_type')
            ->pluck('count', 'content_type')
            ->toArray();

        $byLanguage = (clone $queryBuilder)
            ->select('language', DB::raw('count(*) as count'))
            ->groupBy('language')
            ->pluck('count', 'language')
            ->toArray();

        $averageSentimentScore = (clone $queryBuilder)->avg('sentiment_score');

        $topSources = (clone $queryBuilder)
            ->select('source', DB::raw('count(*) as count'))
            ->groupBy('source')
            ->orderByDesc('count')
            ->take(5)
            ->pluck('count', 'source')
            ->toArray();

        return [
            'total_items' => $totalItems,
            'by_sentiment' => [
                'positive' => $bySentiment['positive'] ?? 0,
                'negative' => $bySentiment['negative'] ?? 0,
                'neutral' => $bySentiment['neutral'] ?? 0,
            ],
            'by_content_type' => $byContentType,
            'by_language' => $byLanguage,
            'average_sentiment_score' => round($averageSentimentScore ?? 0, 4),
            'top_sources' => $topSources,
        ];
    }

    // Placeholder for other report types - these would also need to be optimized
    protected function formatCompetitiveAnalysis($queryBuilder)
    {
        // Example: Fetch top 100 competitive mentions or aggregate data
        // For 10M+ records, avoid ->get() without limits/aggregations.
        return $queryBuilder->limit(100)->get()->toArray();
    }
    protected function formatKeywordPerformance($queryBuilder)
    {
        return $queryBuilder->limit(100)->get()->toArray();
    }
    protected function formatSentimentAnalysis($queryBuilder)
    {
        return $queryBuilder->limit(100)->get()->toArray();
    }
    protected function formatTrendAnalysis($queryBuilder)
    {
        return $queryBuilder->limit(100)->get()->toArray();
    }


    /**
     * Generate report file.
     * Now accepts the query builder for Excel exports.
     */
    protected function generateReportFile(Report $report, $formattedData, $queryBuilder)
    {
        $fileName = 'reports/' . Str::slug($report->title) . '_' . now()->format('Ymd_His') . '.' . $report->format;

        switch ($report->format) {
            case 'pdf':
                // PDF generation can still be memory intensive for very large datasets.
                // Consider limiting data or generating summary PDFs only.
                $pdf = Pdf::loadView('reports.templates.' . $report->type, [
                    'data' => $formattedData, // Pass the already formatted/aggregated data
                    'report' => $report,
                ]);
                Storage::put($fileName, $pdf->output());
                break;

            case 'csv':
            case 'excel':
                // For CSV/Excel, pass the query builder to the export class if it implements FromQuery.
                // If ReportExport expects a collection, you'd need to fetch and chunk here.
                // Assuming ReportExport can handle a Query Builder for raw data exports.
                // If it's for aggregated data (like executive summary), $formattedData is fine.
                if (in_array($report->type, ['executive_summary'])) {
                    $export = new ReportExport([$formattedData], $report->type); // Wrap in array for collection export
                } else {
                    // For detailed reports, the export should directly use the query builder
                    // This requires ReportExport to implement Maatwebsite\Excel\Concerns\FromQuery
                    $export = new ReportExport($queryBuilder, $report->type);
                }
                Excel::store($export, $fileName);
                break;

            case 'json':
                Storage::put($fileName, json_encode($formattedData, JSON_PRETTY_PRINT));
                break;
        }

        return $fileName;
    }

    /**
     * Export all reports
     */
    public function exportAll()
    {
        $this->authorize('report.export');
        $fileName = 'reports/all_reports_export_' . now()->format('Ymd_His') . '.xlsx';

        // Get the base query for all reports, applying current filters
        $reportsQuery = $this->getReportsProperty()->toBase(); // Get the base query builder from paginator

        // Ensure ReportExport is capable of handling a query builder (FromQuery concern)
        $export = new ReportExport($reportsQuery, 'all_reports_detailed');
        Excel::store($export, $fileName);

        $this->dispatch(
            'showToast',
            message: 'Export of all reports initiated. File will be available shortly.',
            type: 'success'
        );

        // Do not return Storage::download here, as it's an asynchronous operation.
        // The user should be notified and can download it from a list of generated reports.
        // For immediate download, this method would need to be synchronous, which is not scalable.
        // A better approach is to generate and then provide a link.
        // For now, we'll just store it and notify.
    }

    /**
     * View a specific report
     */
    public function viewReport($reportId)
    {
        $report = Report::findOrFail($reportId);
        $this->dispatch('report-selected', reportId: $reportId);
    }

    /**
     * Download a report
     */
    public function downloadReport($reportId)
    {
        $this->authorize('report.export');
        $report = Report::findOrFail($reportId);

        if (!$report->file_path || !Storage::exists($report->file_path)) { // Use Storage::exists directly
            $this->dispatch('showToast', message: "Report file not found or not yet generated.", type: 'info');
            return;
        }

        // Ensure the disk is 'local' or 'public' if not 'reports'
        // Assuming 'reports' disk is configured or files are in default 'local' storage
        return Storage::download($report->file_path);
    }


    #[On('delete')]
    public function deleteReport($reportId)
    {
        $this->authorize('report.delete');
        $report = Report::findOrFail($reportId);

        if ($report->file_path && Storage::exists($report->file_path)) { // Use Storage::exists directly
            Storage::delete($report->file_path);
        }

        $report->delete();

        $this->dispatch(
            'showToast',
            message: "Report deleted successfully",
            type: 'success'
        );
    }

    /**
     * Get paginated reports
     */
    public function getReportsProperty()
    {
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        return Report::query()
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('title', 'like', '%' . $this->search . '%')
                        ->orWhere('description', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->typeFilter, function ($query) {
                $query->where('type', $this->typeFilter);
            })
            ->when($this->statusFilter, function ($query) {
                $query->where('status', $this->statusFilter);
            })
            ->when($this->dateRange, function ($query) {
                // Ensure date range is applied correctly for PostgreSQL
                $query->where('created_at', '>=', Carbon::now()->subDays((int)$this->dateRange)->startOfDay());
            })
            ->when($this->serviceFilter && $isSuperAdmin, function ($query) {
                $query->where('service_id', $this->serviceFilter);
            })
            ->when(!$isSuperAdmin, function ($query) use ($user) {
                $query->where('service_id', $user->service_id);
            })
            ->orderBy($this->sortBy, $this->sortDirection)
            ->paginate(15);
    }

    /**
     * Get stats including sentiment and content type
     * Optimized to use database aggregations for large datasets.
     */
    public function getStatsProperty()
    {
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        // Base query for CapturedInformation, applying service filter directly
        $capturedInfoBaseQuery = CapturedInformation::query()
            ->when($this->serviceFilter && $isSuperAdmin, function ($query) {
                $query->where('service_id', $this->serviceFilter);
            })
            ->when(!$isSuperAdmin, function ($query) use ($user) {
                $query->where('service_id', $user->service_id);
            });

        // Aggregate sentiment counts directly in DB
        $bySentiment = (clone $capturedInfoBaseQuery)
            ->select('sentiment', DB::raw('count(*) as count'))
            ->groupBy('sentiment')
            ->pluck('count', 'sentiment')
            ->toArray();

        // Aggregate content type counts directly in DB
        $byContentType = (clone $capturedInfoBaseQuery)
            ->select('content_type', DB::raw('count(*) as count'))
            ->groupBy('content_type')
            ->pluck('count', 'content_type')
            ->toArray();

        // Base query for Reports, applying service filter directly
        $reportsBaseQuery = Report::query()
            ->when($this->serviceFilter && $isSuperAdmin, function ($query) {
                $query->where('service_id', $this->serviceFilter);
            })
            ->when(!$isSuperAdmin, function ($query) use ($user) {
                $query->where('service_id', $user->service_id);
            });

        return [
            'total_reports' => (clone $reportsBaseQuery)->count(),
            'completed_reports' => (clone $reportsBaseQuery)->where('status', 'completed')->count(),
            'processing_reports' => (clone $reportsBaseQuery)->where('status', 'processing')->count(),
            'scheduled_reports' => (clone $reportsBaseQuery)->whereNotNull('scheduled_at')->count(),
            'by_sentiment' => [
                'positive' => $bySentiment['positive'] ?? 0,
                'negative' => $bySentiment['negative'] ?? 0,
                'neutral' => $bySentiment['neutral'] ?? 0,
            ],
            'by_content_type' => $byContentType,
        ];
    }

    public function getServicesProperty()
    {
        return auth()->user()->hasRole('Super Admin')
            ? Service::active()->orderBy('name')->get()
            : collect(); // Regular users don't need to see all services
    }

    #[Layout('components.layouts.app')]
    #[Title('Reports Management')]
    public function render()
    {
        $breadcrumbs = [
            ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard')],
            ['label' => __('app.breadcrumb.administration'), 'url' => route('admin.reports.management')],
            ['label' => __('app.breadcrumb.reports')],
        ];

        return view('livewire.admin.reports.index', [
            'reports' => $this->reports,
            'stats' => $this->stats,
            'services' => $this->services,
            'isSuperAdmin' => auth()->user()->hasRole('Super Admin'),
            'reportTypes' => [
                'competitive_analysis' => 'Competitive Analysis',
                'keyword_performance' => 'Keyword Performance',
                'sentiment_analysis' => 'Sentiment Analysis',
                'trend_analysis' => 'Trend Analysis',
                'executive_summary' => 'Executive Summary',
            ],
            'statusOptions' => [
                'pending' => 'Pending',
                'processing' => 'Processing',
                'completed' => 'Completed',
                'failed' => 'Failed',
            ],
            'formatOptions' => [
                'pdf' => 'PDF',
                'csv' => 'CSV',
                'excel' => 'Excel',
                'json' => 'JSON',
            ],
            'scheduleOptions' => [
                'once' => 'Once',
                'daily' => 'Daily',
                'weekly' => 'Weekly',
                'monthly' => 'Monthly',
            ],
        ])->layout('components.layouts.app', [
            'breadcrumbs' => $breadcrumbs,
        ]);
    }
}
