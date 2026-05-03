<?php

namespace App\Livewire\Dashboard;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\{
    Keyword,
    Competitor,
    CapturedInformation,
    Alert,
    Category,
    User,
    Report,
    DataShare,
    SummarizationLog,
    SourcePreference,
    AlertCondition,
    Service,
    MonitoringPool
};
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class Index extends Component
{
    public array $stats = [];
    public array $recentCaptures = [];
    public Collection $recentReports;
    public Collection $recentDataShares;
    public array $userStats = [];
    public array $alertConditionStats = [];
    public array $categoryStats = [];

    public string $startDate;
    public string $endDate;
    public int|string|null $serviceId = null;

    public string $activeTab = 'trends';

    protected $currentUser;
    protected int $cacheDurationMinutes = 10;
    public $services;

    public function mount(): void
    {
        $this->currentUser = auth()->user();

        // Superadmins bypass service_id filtering (see usage in queries)
        if (auth()->user()->isSuperAdmin()) {
            $this->serviceId = null;
        } else {
            $this->serviceId = auth()->user()->service_id ?? null;
        }

        $this->endDate = Carbon::today()->format('Y-m-d');
        $this->startDate = Carbon::today()->subDays(29)->format('Y-m-d');


        // Load all services for the dropdown or display (only if superadmin to avoid performance issues)
        $this->services = auth()->user()->isSuperAdmin() ? Service::orderBy('name')->get() : collect();

        $this->loadAllData();
    }

    /**
     * Safely get the current user ID, refreshing the user if needed
     */
    private function getCurrentUserId(): ?string
    {
        if (!$this->currentUser) {
            $this->currentUser = auth()->user();
        }
        
        return $this->currentUser?->id;
    }

    public function applyServiceFilter(): void
    {
        $this->loadAllData();
    }

    public function updatedServiceId($value)
    {
        if (!auth()->user()->isSuperAdmin()) {
            // Non-super admins cannot change serviceId — force their own service
            $this->serviceId = auth()->user()->service_id;
        } else {
            // Super admins can set to any value or null (all services)
            $this->serviceId = $value;
        }

        $this->loadAllData();
    }

    private function parseDate(string $date): Carbon
    {
        try {
            return Carbon::parse($date);
        } catch (\Exception $e) {
            return Carbon::today();
        }
    }

    private function getStartDate(): Carbon
    {
        return $this->parseDate($this->startDate)->startOfDay();
    }

    private function getEndDate(): Carbon
    {
        return $this->parseDate($this->endDate)->endOfDay();
    }

    private function loadAllData(): void
    {
        $cacheKey = 'dashboard_data_' . md5(json_encode([
            'serviceId' => $this->serviceId,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'userId' => auth()->user()->id,
        ]));

        $cachedData = Cache::get($cacheKey);

        if ($cachedData) {
            $this->stats = $cachedData['stats'];
            $this->recentCaptures = $cachedData['recentCaptures'];
            $this->recentReports = $cachedData['recentReports'];
            $this->recentDataShares = $cachedData['recentDataShares'];
            $this->userStats = $cachedData['userStats'];
            $this->alertConditionStats = $cachedData['alertConditionStats'];
            $this->categoryStats = $cachedData['categoryStats'];
        } else {
            $this->loadStats();
            $this->loadRecentCaptures();
            $this->loadRecentReports();
            $this->loadRecentDataShares();
            $this->loadUserStats();
            $this->loadAlertConditionStats();
            $this->loadCategoryStats();

            Cache::put($cacheKey, [
                'stats' => $this->stats,
                'recentCaptures' => $this->recentCaptures,
                'recentReports' => $this->recentReports,
                'recentDataShares' => $this->recentDataShares,
                'userStats' => $this->userStats,
                'alertConditionStats' => $this->alertConditionStats,
                'categoryStats' => $this->categoryStats,
            ], now()->addMinutes($this->cacheDurationMinutes));
        }

        $this->dispatch('dateRangeUpdated', [
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'serviceId' => $this->serviceId,
        ]);
    }

    public function applyDateFilter(): void
    {
        if (empty($this->startDate) || empty($this->endDate)) {
            $this->endDate = Carbon::today()->format('Y-m-d');
            $this->startDate = Carbon::today()->subDays(29)->format('Y-m-d');
        }

        $this->startDate = $this->getStartDate()->format('Y-m-d');
        $this->endDate = $this->getEndDate()->format('Y-m-d');

        $this->loadAllData();
    }

    private function getBaseCapturedInformationQuery()
    {
        $query = CapturedInformation::query();

        if ($this->serviceId) {
            $query->where('service_id', $this->serviceId);
        }

        $query->whereBetween('date_captured', [$this->getStartDate(), $this->getEndDate()]);

        return $query;
    }

    private function loadStats(): void
    {
        $serviceId = $this->serviceId;
        $start = $this->getStartDate();
        $end = $this->getEndDate();

        $capturedInfoStats = CapturedInformation::query()
            ->when($serviceId, fn($q) => $q->where('service_id', $serviceId))
            ->select(
                DB::raw('COUNT(*) as total_captures_in_range'),
                DB::raw('COUNT(CASE WHEN date_captured::date = ? THEN 1 END) as captured_today_current'),
                DB::raw('COUNT(CASE WHEN date_captured >= ? THEN 1 END) as captured_this_week_current'),
                DB::raw('COUNT(CASE WHEN date_captured >= ? THEN 1 END) as captured_this_month_current')
            )
            ->setBindings([
                Carbon::today()->toDateString(),
                now()->startOfWeek(),
                now()->startOfMonth()
            ])
            ->first() ?? (object)[
                'total_captures_in_range' => 0,
                'captured_today_current' => 0,
                'captured_this_week_current' => 0,
                'captured_this_month_current' => 0,
            ];

        $keywordCounts = Keyword::query()
            ->when($serviceId, fn($q) => $q->where('service_id', $serviceId))
            ->select(
                DB::raw('COUNT(*) as total'),
                DB::raw('COUNT(CASE WHEN is_active = true THEN 1 END) as active')
            )
            ->first() ?? (object)['total' => 0, 'active' => 0];

        $competitorCounts = Competitor::query()
            ->when($serviceId, fn($q) => $q->where('service_id', $serviceId))
            ->select(
                DB::raw('COUNT(*) as total'),
                DB::raw('COUNT(CASE WHEN is_active = true THEN 1 END) as active')
            )
            ->first() ?? (object)['total' => 0, 'active' => 0];

        $this->stats = [
            'keywords' => [
                'total' => $keywordCounts->total,
                'active' => $keywordCounts->active,
            ],
            'competitors' => [
                'total' => $competitorCounts->total,
                'active' => $competitorCounts->active,
            ],
            'captured_today' => $capturedInfoStats->captured_today_current,
            'captured_week' => $capturedInfoStats->captured_this_week_current,
            'captured_month' => $capturedInfoStats->captured_this_month_current,
            'total_captures' => $capturedInfoStats->total_captures_in_range,

            'total_users' => User::when($serviceId, fn($q) => $q->where('service_id', $serviceId))->count(),
            'total_reports' => Report::when($serviceId, fn($q) => $q->where('service_id', $serviceId))->count(),
            'total_categories' => Category::when($serviceId, fn($q) => $q->where('service_id', $serviceId))->count(),
            'total_source_preferences' => SourcePreference::count(),
        ];

        $this->stats['capture_rate'] = ($this->stats['captured_month'] > 0 && $this->stats['total_captures'] > 0)
            ? round(($this->stats['captured_month'] / $this->stats['total_captures']) * 100, 2) . '%'
            : '0%';

        $this->stats['accuracy'] = 'N/A';
    }

    private function loadRecentCaptures(): void
    {
        $this->recentCaptures = $this->getBaseCapturedInformationQuery()
            ->with(['monitorable'])
            ->recentFirst()
            ->limit(5)
            ->get()
            ->filter(fn($capture) => $capture->monitorable !== null)
            ->map(fn($capture) => [
                'id' => $capture->id,
                'summary' => $capture->short_summary ?? \Illuminate\Support\Str::limit($capture->summary, 100),
                'source' => $capture->source,
                'link_to_source' => $capture->link_to_source,
                'date_captured' => $capture->date_captured->diffForHumans(),
                'sentiment' => $capture->sentiment,
                'sentiment_color' => $capture->sentiment_color,
                'sentiment_icon' => $capture->sentiment_icon,
                'related_entity' => $capture->monitorable->name ?? 'N/A',
                'content_type' => str_replace('_', ' ', ucfirst($capture->content_type)),
            ])->toArray();
    }

    private function loadRecentReports(): void
    {
        $query = Report::query();

        if (!auth()->user()->isSuperAdmin()) {
            $query->where('user_id', $this->getCurrentUserId())
                ->when($this->serviceId, fn($q) => $q->where('service_id', $this->serviceId));
        }

        $this->recentReports = $query->whereBetween('created_at', [$this->getStartDate(), $this->getEndDate()])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();
    }

    private function loadRecentDataShares(): void
    {
        $query = DataShare::query();

        if (!auth()->user()->isSuperAdmin()) {
            $query->where('user_id', $this->getCurrentUserId())
                ->when($this->serviceId, fn($q) => $q->where('service_id', $this->serviceId));
        }

        $this->recentDataShares = $query->whereBetween('created_at', [$this->getStartDate(), $this->getEndDate()])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();
    }

    private function loadUserStats(): void
    {
        $serviceId = $this->serviceId;

        $userBaseQuery = User::query()->when($serviceId, fn($q) => $q->where('service_id', $serviceId));

        $totalUsers = (clone $userBaseQuery)->count();
        $activeUsers = (clone $userBaseQuery)->where('is_active', true)->count();

        $usersWithAlerts = (clone $userBaseQuery)
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('alerts')
                    ->whereColumn('alerts.user_id', 'users.id');
            })
            ->count();

        $usersWithKeywords = (clone $userBaseQuery)
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('keywords')
                    ->whereColumn('keywords.service_id', 'users.service_id');
            })
            ->count();

        $usersWithCompetitors = (clone $userBaseQuery)
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('competitors')
                    ->whereColumn('competitors.service_id', 'users.service_id');
            })
            ->count();

        $this->userStats = [
            'total_users' => $totalUsers,
            'active_users' => $activeUsers,
            'users_with_alerts_enabled' => $usersWithAlerts,
            'users_with_keywords' => $usersWithKeywords,
            'users_with_competitors' => $usersWithCompetitors,
            'total_services' => Service::count(),
        ];
    }

    private function loadAlertConditionStats(): void
    {
        $serviceId = $this->serviceId;

        $this->alertConditionStats = [
            'total_conditions' => AlertCondition::when($serviceId, fn($q) => $q->where('service_id', $serviceId))->count(),
            'active_conditions' => AlertCondition::where('is_active', 1)->when($serviceId, fn($q) => $q->where('service_id', $serviceId))->count(),
            'conditions_by_severity' => AlertCondition::select('severity', DB::raw('count(*) as count'))
                ->when($serviceId, fn($q) => $q->where('service_id', $serviceId))
                ->groupBy('severity')
                ->limit(5)
                ->get()
                ->pluck('count', 'severity')
                ->toArray(),
        ];
    }

    private function loadCategoryStats(): void
    {
        $serviceId = $this->serviceId;

        $this->categoryStats = Category::select(
            'categories.name',
            DB::raw('COUNT(DISTINCT keywords.id) as keyword_count'),
            DB::raw('COUNT(DISTINCT competitors.id) as competitor_count')
        )
            ->leftJoin('keywords', function ($join) use ($serviceId) {
                $join->on('categories.id', '=', 'keywords.category_id')
                    ->when($serviceId, fn($q) => $q->where('keywords.service_id', $serviceId));
            })
            ->leftJoin('competitors', function ($join) use ($serviceId) {
                $join->on('categories.id', '=', 'competitors.category_id')
                    ->when($serviceId, fn($q) => $q->where('competitors.service_id', $serviceId));
            })
            ->when($serviceId, fn($q) => $q->where('categories.service_id', $serviceId))
            ->groupBy('categories.id', 'categories.name')
            ->orderBy('categories.name')
            ->limit(5)
            ->get()
            ->toArray();
    }

    public function setActiveTab(string $tabId): void
    {
        $this->activeTab = $tabId;
    }

    #[Layout('components.layouts.app')]
    #[Title('Dashboard - Strategic Intelligence')]
    public function render()
    {
        $breadcrumbs = [
         ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard')],
         ['label' =>  __('app.breadcrumb.overview')]
        ];
        return view('livewire.dashboard.index')->layout('components.layouts.app',['breadcrumbs' => $breadcrumbs]);
    }
}
