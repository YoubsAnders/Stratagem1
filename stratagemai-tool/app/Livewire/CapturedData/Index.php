<?php

namespace App\Livewire\CapturedData;

use App\Models\Keyword;
use App\Models\Competitor;
use App\Models\CapturedInformation;
use App\Models\Service;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Layout;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\CapturedDataExport;

class Index extends Component
{
    use WithPagination, AuthorizesRequests;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $sourceFilter = '';
    public $sentimentFilter = '';
    public $contentTypeFilter = '';
    public $keywordFilter = '';
    public $competitorFilter = '';
    public $selectedKeywords = [];
    public $selectedCompetitors = [];
    public $dateRange = '1'; // Default to today only
    public $customStartDate = null;
    public $sortBy = 'date_captured';
    public $sortDirection = 'desc';
    public $serviceFilter = '';
    public $perPage = 50;

    public $selectedItems = [];
    public $selectAll = false;
    public $exportFormat = 'xlsx';
    public $currentExportId = null;
    public bool $showExportModal = false;
    public $exportFinished = false;
    public $exportFileName = null;
    public $exportUrl = null;

    // Detail modal properties
    public bool $showDetailModal = false;
    public $selectedCapture = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'sourceFilter' => ['except' => ''],
        'sentimentFilter' => ['except' => ''],
        'contentTypeFilter' => ['except' => ''],
        'keywordFilter' => ['except' => ''],
        'competitorFilter' => ['except' => ''],
        'dateRange' => ['except' => '7'],
        'sortBy' => ['except' => 'date_captured'],
        'sortDirection' => ['except' => 'desc'],
        'serviceFilter' => ['except' => ''],
    ];

    protected $listeners = ['exportCompleted' => 'handleExportCompleted'];

    public function mount()
    {
        $this->authorize('captured_data.view');
        
        // Check for external filter parameters
        if (request()->has('keyword_ids')) {
            $this->selectedKeywords = is_array(request('keyword_ids')) ? request('keyword_ids') : [request('keyword_ids')];
        }
        if (request()->has('competitor_ids')) {
            $this->selectedCompetitors = is_array(request('competitor_ids')) ? request('competitor_ids') : [request('competitor_ids')];
        }
        if (request()->has('start_date')) {
            $this->dateRange = 'custom';
            $this->customStartDate = request('start_date');
        }
    }

    public function updated($field)
    {
        if (Str::startsWith($field, ['search', 'sourceFilter', 'sentimentFilter', 'contentTypeFilter', 'keywordFilter', 'competitorFilter', 'dateRange', 'serviceFilter'])) {
            $this->resetPage();
            $this->resetSelection();
            
            // Clear stats cache to force immediate refresh when any filter changes
            $this->clearStatsCache();
        }
    }

    public function updatedPage()
    {
        $this->resetSelection();
    }

    public function resetSelection()
    {
        $this->selectedItems = [];
        $this->selectAll = false;
    }

    public function updatedSelectAll($value)
    {
        if ($value) {
            $this->selectedItems = $this->capturedData->pluck('id')->toArray();
        } else {
            $this->resetSelection();
        }
    }

    #[On('delete')]
    public function delete($captureId)
    {
        $this->authorize('captured_data.delete');
        CapturedInformation::where('id', $captureId)->delete();
        $this->dispatch('showToast', message: __('admin.captured_data_deleted_success'), type: 'success');
    }

    #[On('bulkDelete')]
    public function bulkDelete()
    {
        $this->authorize('captured_data.bulk-actions');
        if (!count($this->selectedItems)) return;

        CapturedInformation::whereIn('id', $this->selectedItems)->delete();
        $this->dispatch('showToast', message: __('admin.items_deleted_count', ['count' => count($this->selectedItems)]), type: 'success');
        $this->resetSelection();
    }

    public function export()
    {
        $this->authorize('captured_data.export');

        $validFormats = ['xlsx', 'csv', 'pdf'];
        if (!in_array($this->exportFormat, $validFormats)) {
            $this->dispatch('showToast', message: __('admin.invalid_export_format'), type: 'error');
            return;
        }

        $this->resetExportState();
        $query = $this->getBaseCapturedDataQuery();

        if ($this->exportFormat === 'pdf') {
            $data = $query->limit(50)->get(); // Limit for strategic watch format
            $fileName = 'veille_strategique_' . now()->format('Ymd_His') . '.pdf';
            $filePath = storage_path("app/public/{$fileName}");

            Pdf::loadView('exports.pdf.strategic-watch', [
                'data' => $data,
                'filters' => $this->prepareFiltersArray(),
                'generatedBy' => auth()->user()->name ?? 'System',
                'generatedAt' => now()->format('Y-m-d H:i:s'),
                'appName' => config('app.name'),
            ])
                ->setPaper('a4', 'portrait')
                ->save($filePath);

            $this->exportFinished = true;
            $this->exportFileName = $fileName;
            $this->exportUrl = asset("storage/{$fileName}");
            $this->dispatch('showToast', message: __('admin.pdf_export_ready', ['url' => $this->exportUrl]), type: 'success');
        } else {
            $this->currentExportId = (string) Str::uuid();
            $fileName = 'captured_data_' . now()->format('Ymd_His') . '.' . $this->exportFormat;

            session(['export_file_name_' . $this->currentExportId => $fileName]);
            session(['export_format_' . $this->currentExportId => $this->exportFormat]);

            Excel::queue(new CapturedDataExport($this->prepareFiltersArray(), $this->currentExportId), $fileName, 'public', $this->exportFormat);
            $this->dispatch('showToast', message: __('admin.export_started_notification'), type: 'info');
        }

        $this->showExportModal = false;
    }

    public function checkExportStatus()
    {
        if (!$this->currentExportId || $this->exportFinished) return;

        $fileName = session('export_file_name_' . $this->currentExportId);
        if ($fileName && \Storage::disk('public')->exists($fileName)) {
            $this->exportFinished = true;
            $this->exportFileName = $fileName;
            $this->exportUrl = asset('storage/' . $fileName);
            $this->dispatch('showToast', message: __('admin.export_completed_download', ['url' => $this->exportUrl]), type: 'success');
            $this->currentExportId = null;
        }
    }

    public function resetExportState()
    {
        $this->exportFinished = false;
        $this->exportFileName = null;
        $this->exportUrl = null;
        session()->forget('export_file_name_' . $this->currentExportId);
        session()->forget('export_format_' . $this->currentExportId);
        $this->currentExportId = null;
    }

    protected function prepareFiltersArray(): array
    {
        $user = auth()->user();
        return [
            'search' => $this->search,
            'sourceFilter' => $this->sourceFilter,
            'sentimentFilter' => $this->sentimentFilter,
            'contentTypeFilter' => $this->contentTypeFilter,
            'keywordFilter' => $this->keywordFilter,
            'competitorFilter' => $this->competitorFilter,
            'dateRange' => $this->dateRange,
            'serviceFilter' => $this->serviceFilter,
            'sortBy' => $this->sortBy,
            'sortDirection' => $this->sortDirection,
            'userServiceId' => $user->service_id,
            'isSuperAdmin' => $user->hasRole('Super Admin'),
        ];
    }

    protected function getBaseCapturedDataQuery()
    {
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        // Optimized query with minimal selected columns for better performance
        $query = CapturedInformation::select([
            'id', 'title', 'summary', 'source', 'sentiment', 'content_type',
            'date_captured', 'service_id', 'monitorable_type', 'monitorable_id',
            'link_to_source'
        ])
        // ->with(['monitorable' => function($query) {
        //     // Only load essential fields for the relationship
        //     $query->select('id', 'name', 'phrase', 'relationship_type');
        // }])
        ->when($this->search, function($q) {
            // Use full-text search for better performance on large datasets
            if (strlen($this->search) > 2) {
                $q->whereRaw("search_vector @@ plainto_tsquery('english', ?)", [$this->search]);
            } else {
                // Fallback to LIKE for short searches
                $q->where(function($subQuery) {
                    $subQuery->where('title', 'ilike', "%{$this->search}%")
                             ->orWhere('summary', 'ilike', "%{$this->search}%")
                             ->orWhere('source', 'ilike', "%{$this->search}%");
                });
            }
        })
        ->when($this->sourceFilter, fn($q) => $q->where('source', 'ilike', "%{$this->sourceFilter}%"))
        ->when($this->sentimentFilter, fn($q) => $q->where('sentiment', $this->sentimentFilter))
        ->when($this->contentTypeFilter, fn($q) => $q->where('content_type', $this->contentTypeFilter))
        ->when($this->keywordFilter, fn($q) => $q->where([
            'monitorable_type' => Keyword::class,
            'monitorable_id' => $this->keywordFilter
        ]))
        ->when($this->competitorFilter, fn($q) => $q->where([
            'monitorable_type' => Competitor::class,
            'monitorable_id' => $this->competitorFilter
        ]))
        ->when(!empty($this->selectedKeywords), fn($q) => $q->where(function($query) {
            $query->where('monitorable_type', Keyword::class)
                  ->whereIn('monitorable_id', $this->selectedKeywords);
        }))
        ->when(!empty($this->selectedCompetitors), fn($q) => $q->where(function($query) {
            $query->where('monitorable_type', Competitor::class)
                  ->whereIn('monitorable_id', $this->selectedCompetitors);
        }))
        ->when($this->dateRange !== 'all', function($q) {
            if ($this->dateRange === '1') {
                // Today only - from start of today to end of today
                $q->whereBetween('date_captured', [
                    now()->startOfDay(),
                    now()->endOfDay()
                ]);
            } else {
                // Other ranges - last X days
                $q->where('date_captured', '>=', now()->subDays((int)$this->dateRange));
            }
        })
        ->orderBy($this->sortBy, $this->sortDirection);

        // Apply service filtering - Super Admin can see all services or filter by specific service
        if ($isSuperAdmin) {
            if ($this->serviceFilter) {
                $query->where('service_id', $this->serviceFilter);
            }
            // Super admin sees all data if no service filter is applied
        } else {
            // Regular users only see their service data
            $query->where('service_id', $user->service_id);
        }

        return $query;
    }

    public function getCapturedDataProperty()
    {
        // Cap the per-page value for performance, but let paginate handle the limiting
        $perPage = min($this->perPage, 500);
        
        // Use regular paginate for all page sizes
        return $this->getBaseCapturedDataQuery()->paginate($perPage);
    }

    public function updatedDateRange()
    {
        // Reset pagination when date range changes
        $this->resetPage();
        
        // Clear stats cache to force immediate refresh when date range changes
        // Use a broader cache clear to ensure we get fresh stats
        $this->clearStatsCache();
    }
    
    private function clearStatsCache()
    {
        // Clear all stats cache entries for this user to ensure fresh data
        $userId = auth()->id();
        $cachePattern = "captured_data_stats_{$userId}_*";
        
        // Since Laravel doesn't have a built-in way to clear cache by pattern,
        // we'll clear the specific cache key that will be generated
        $cacheKey = 'captured_data_stats_' . $userId . '_' . md5(serialize($this->getFilterArray()));
        Cache::forget($cacheKey);
    }

    public function setFiltersFromJob($jobData)
    {
        // Extract keyword and competitor IDs from job data
        $keywordIds = [];
        $competitorIds = [];
        
        if (isset($jobData['keywords']) && is_array($jobData['keywords'])) {
            foreach ($jobData['keywords'] as $keyword) {
                if (isset($keyword['id'])) {
                    $keywordIds[] = $keyword['id'];
                }
            }
        }
        
        if (isset($jobData['competitors']) && is_array($jobData['competitors'])) {
            foreach ($jobData['competitors'] as $competitor) {
                if (isset($competitor['id'])) {
                    $competitorIds[] = $competitor['id'];
                }
            }
        }
        
        // Set the filters
        $this->selectedKeywords = $keywordIds;
        $this->selectedCompetitors = $competitorIds;
        
        // Set date range to show data from job start time
        if (isset($jobData['started_at'])) {
            $this->dateRange = 'custom';
            $this->customStartDate = $jobData['started_at'];
        }
        
        $this->resetPage();
        $this->clearStatsCache();
    }

    public function updatedPerPage()
    {
        // Reset pagination when per page changes
        $this->resetPage();
    }

    public function getKeywordsProperty()
    {
        return Cache::remember('keywords_' . auth()->id(), 300, function () {
            $query = Keyword::active();
            return $this->serviceFilter ? $query->where('service_id', $this->serviceFilter)->get() : $query->get();
        });
    }

    public function getCompetitorsProperty()
    {
        return Cache::remember('competitors_' . auth()->id(), 300, function () {
            $query = Competitor::active();
            return $this->serviceFilter ? $query->where('service_id', $this->serviceFilter)->get() : $query->get();
        });
    }

    public function getSourcesProperty()
    {
        return Cache::remember('sources_' . auth()->id(), 300, function () {
            return CapturedInformation::select('source')
                ->distinct()
                ->whereNotNull('source')
                ->pluck('source')
                ->sort()
                ->values();
        });
    }

    public function getServicesProperty()
    {
        return auth()->user()->hasRole('Super Admin')
            ? Cache::remember('services', 600, fn() => Service::active()->orderBy('name')->get())
            : collect();
    }

    public function getStatsProperty()
    {
        $cacheKey = 'captured_data_stats_' . auth()->id() . '_' . md5(serialize($this->getFilterArray()));
        
        return Cache::remember($cacheKey, 60, function () { // 1 minute cache for real-time feel
            $user = auth()->user();
            $isSuperAdmin = $user->hasRole('Super Admin');
            
            // Check if we have any complex filters that require detailed querying
            $hasComplexFilters = $this->search || $this->sourceFilter || $this->contentTypeFilter ||
                                $this->keywordFilter || $this->competitorFilter || $this->sentimentFilter;
            
            if (!$hasComplexFilters && $this->dateRange === 'all') {
                // Use ultra-fast materialized view for all-time stats only
                $serviceId = $isSuperAdmin && $this->serviceFilter ? $this->serviceFilter :
                           (!$isSuperAdmin ? $user->service_id : null);
                
                $result = \DB::selectOne("SELECT * FROM get_service_stats(?)", [$serviceId]);
                
                if ($result) {
                    $stats = [
                        'total' => $result->total_count ?? 0,
                        'positive' => $result->positive_count ?? 0,
                        'negative' => $result->negative_count ?? 0,
                        'recent' => $result->recent_count ?? 0,
                    ];
                } else {
                    // Fallback if materialized view is not available
                    $stats = $this->getStatsFromQuery();
                }
            } else {
                // Use optimized queries for filtered results (including 7-day periods)
                $stats = $this->getStatsFromQuery();
            }
            
            // Format large numbers for display
            $stats['total_display'] = $this->formatLargeNumber($stats['total']);
            $stats['positive_display'] = $this->formatLargeNumber($stats['positive']);
            $stats['negative_display'] = $this->formatLargeNumber($stats['negative']);
            $stats['recent_display'] = $this->formatLargeNumber($stats['recent']);
            
            return $stats;
        });
    }
    
    private function getStatsFromQuery()
    {
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');
        
        // Build base conditions for all stats queries
        $baseConditions = [];
        $baseParams = [];
        
        // Service filtering - match the main query logic exactly
        if ($isSuperAdmin) {
            if ($this->serviceFilter) {
                $baseConditions[] = 'service_id = ?';
                $baseParams[] = $this->serviceFilter;
            }
            // Super admin sees all data if no service filter is applied
        } else {
            // Regular users only see their service data
            $baseConditions[] = 'service_id = ?';
            $baseParams[] = $user->service_id;
        }
        
        // Date range filtering - match the main query logic
        if ($this->dateRange !== 'all') {
            if ($this->dateRange === '1') {
                // Today only - from start of today to end of today
                $baseConditions[] = 'date_captured >= ? AND date_captured <= ?';
                $baseParams[] = now()->startOfDay();
                $baseParams[] = now()->endOfDay();
            } else {
                // Other ranges - last X days
                $baseConditions[] = 'date_captured >= ?';
                $baseParams[] = now()->subDays((int)$this->dateRange);
            }
        }
        
        // Content type filtering
        if ($this->contentTypeFilter) {
            $baseConditions[] = 'content_type = ?';
            $baseParams[] = $this->contentTypeFilter;
        }
        
        // Sentiment filtering
        if ($this->sentimentFilter) {
            $baseConditions[] = 'sentiment = ?';
            $baseParams[] = $this->sentimentFilter;
        }
        
        // Source filtering
        if ($this->sourceFilter) {
            $baseConditions[] = 'source ILIKE ?';
            $baseParams[] = "%{$this->sourceFilter}%";
        }
        
        // Monitorable filtering
        if ($this->keywordFilter) {
            $baseConditions[] = 'monitorable_type = ? AND monitorable_id = ?';
            $baseParams[] = Keyword::class;
            $baseParams[] = $this->keywordFilter;
        } elseif ($this->competitorFilter) {
            $baseConditions[] = 'monitorable_type = ? AND monitorable_id = ?';
            $baseParams[] = Competitor::class;
            $baseParams[] = $this->competitorFilter;
        }
        
        $whereClause = !empty($baseConditions) ? 'WHERE ' . implode(' AND ', $baseConditions) : '';
        
        // For search, we need to use the Laravel query builder for complex full-text search
        $hasSearchFilter = $this->search && strlen($this->search) > 2;
        
        if ($hasSearchFilter) {
            // Use Laravel query builder for complex searches
            $baseQuery = $this->getBaseCapturedDataQuery();
            return [
                'total' => $baseQuery->count(),
                'positive' => (clone $baseQuery)->where('sentiment', 'positive')->count(),
                'negative' => (clone $baseQuery)->where('sentiment', 'negative')->count(),
                'recent' => (clone $baseQuery)->where('date_captured', '>=', now()->subDay())->count(),
            ];
        } else {
            // Use optimized raw SQL for better performance on large datasets
            $totalQuery = "SELECT COUNT(*) as count FROM captured_information {$whereClause}";
            $positiveQuery = "SELECT COUNT(*) as count FROM captured_information {$whereClause}" . (!empty($baseConditions) ? ' AND ' : 'WHERE ') . "sentiment = 'positive'";
            $negativeQuery = "SELECT COUNT(*) as count FROM captured_information {$whereClause}" . (!empty($baseConditions) ? ' AND ' : 'WHERE ') . "sentiment = 'negative'";
            $recentQuery = "SELECT COUNT(*) as count FROM captured_information {$whereClause}" . (!empty($baseConditions) ? ' AND ' : 'WHERE ') . "date_captured >= ?";
            
            // Debug logging for 7-day period
            if ($this->dateRange === '7') {
                \Log::info('7-day stats query debug', [
                    'whereClause' => $whereClause,
                    'baseConditions' => $baseConditions,
                    'baseParams' => $baseParams,
                    'totalQuery' => $totalQuery,
                    'positiveQuery' => $positiveQuery,
                ]);
            }
            
            return [
                'total' => \DB::selectOne($totalQuery, $baseParams)->count ?? 0,
                'positive' => \DB::selectOne($positiveQuery, $baseParams)->count ?? 0,
                'negative' => \DB::selectOne($negativeQuery, $baseParams)->count ?? 0,
                'recent' => \DB::selectOne($recentQuery, array_merge($baseParams, [now()->subDay()]))->count ?? 0,
            ];
        }
    }
    
    private function formatLargeNumber($number)
    {
        if ($number >= 1000000) {
            return number_format($number / 1000000, 1) . 'M';
        } elseif ($number >= 1000) {
            return number_format($number / 1000, 1) . 'K';
        } else {
            return number_format($number);
        }
    }

    private function getFilterArray()
    {
        return [
            'search' => $this->search,
            'sourceFilter' => $this->sourceFilter,
            'sentimentFilter' => $this->sentimentFilter,
            'contentTypeFilter' => $this->contentTypeFilter,
            'keywordFilter' => $this->keywordFilter,
            'competitorFilter' => $this->competitorFilter,
            'dateRange' => $this->dateRange,
            'serviceFilter' => $this->serviceFilter,
        ];
    }

    #[Layout('components.layouts.app')]
    #[Title('Captured Data Management')]
    public function render()
    {
        $breadcrumbs = [
            ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard')],
            ['label' => __('app.breadcrumb.captured_data')],
        ];

        return view('livewire.captured-data.index', [
            'capturedData' => $this->capturedData,
            'keywords' => $this->keywords,
            'competitors' => $this->competitors,
            'sources' => $this->sources,
            'services' => $this->services,
            'stats' => $this->stats,
            'isSuperAdmin' => auth()->user()->hasRole('Super Admin'),
        ])->layout('components.layouts.app', [
            'breadcrumbs' => $breadcrumbs,
        ]);
    }

    public function showDetails($captureId)
    {
        $this->selectedCapture = CapturedInformation::find($captureId);
        $this->showDetailModal = true;
    }

    public function closeDetailModal()
    {
        $this->showDetailModal = false;
        $this->selectedCapture = null;
    }

    public function refreshStats()
    {
        // Clear the stats cache to force refresh
        $cacheKey = 'captured_data_stats_' . auth()->id() . '_' . md5(serialize($this->getFilterArray()));
        Cache::forget($cacheKey);
        
        // This will trigger a re-render of the stats
        $this->dispatch('statsRefreshed');
    }

    public function sortBy($field)
    {
        if ($this->sortBy === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $field;
            $this->sortDirection = 'asc';
        }
        
        $this->resetPage();
        $this->resetSelection();
    }
}
