<?php

namespace App\Livewire\Admin\Keywords;

use App\Models\Keyword;
use App\Models\Category;
use App\Models\Language;
use App\Services\CrawlJobService;
use App\Models\AlertCondition;
use App\Models\CountryConfiguration;
use App\Models\GeographicFocus;
use App\Models\SourceExclusion;
use App\Models\SourcePreference;
use App\Models\Source;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination, AuthorizesRequests;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $categoryFilter = '';
    public $statusFilter = '';
    public $serviceFilter = '';
    public $sortBy = 'name';
    public $sortDirection = 'asc';

    // Form properties
    public $showModal = false;
    public $editMode = false;
    public $keywordId;
    public $selectedKeywords = [];

    public $phrase = '';
    public $category_id = '';
    public $fetch_frequency = 'daily';
    public $custom_frequency_hours = null;
    public $data_retention_months = 9;
    public $geographic_focus = [];
    public $languages = [];
    public $source_preferences = [];
    public $source_exclusions = [];
    public $alert_conditions = [];
    public $is_active = true;

    // Sources
    public $sources = [];
    public $selectedCategorySources = [];

    public $perPage = 10;
    protected $queryString = [
        'search' => ['except' => ''],
        'categoryFilter' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'serviceFilter' => ['except' => ''],
        'sortBy' => ['except' => 'name'],
        'sortDirection' => ['except' => 'desc'],
    ];

    protected $rules = [
        'phrase' => 'required|string|max:255',
        'category_id' => 'required|exists:categories,id',
        'fetch_frequency' => 'required|in:hourly,daily,weekly,custom',
        'custom_frequency_hours' => 'nullable|integer|min:1|max:8760|required_if:fetch_frequency,custom',
        'data_retention_months' => 'required|integer|min:1|max:120',
        'geographic_focus' => 'required|array',
        'geographic_focus.*' => 'exists:geographic_focuses,id',
        'languages' => 'required|array',
        'languages.*' => 'exists:languages,id',
        'alert_conditions' => 'nullable|array',
        'alert_conditions.*' => 'exists:alert_conditions,id',
        'is_active' => 'boolean',
        'sources' => 'nullable|array',
        'sources.*' => 'exists:sources,id',
    ];


    // Computed Option Properties
    private function getAllowedGeographicFocusCodes(): array
    {
        // Limiter aux trois pays demandés
        return ['CM', 'CF', 'TD']; // Cameroun, Centrafrique, Tchad
    }

    public function getGeographicFocusOptionsProperty()
    {
        // Utiliser le pays actif pour filtrer les options géographiques
        $activeCountry = CountryConfiguration::getActiveCountry();

        if ($activeCountry) {
            // Retourner seulement le pays actif
            return GeographicFocus::active()
                ->where('code', $activeCountry->country_code)
                ->ordered()
                ->pluck('name', 'id')
                ->toArray();
        }

        // Fallback: utiliser les pays autorisés
        return GeographicFocus::active()
            ->whereIn('code', $this->getAllowedGeographicFocusCodes())
            ->ordered()
            ->pluck('name', 'id')
            ->toArray();
    }

    public function getLanguageOptionsProperty()
    {
        return Language::getOptions();
    }

    public function getSourcePreferencesOptionsProperty()
    {
        return SourcePreference::getOptions();
    }

    public function getSourceExclusionsOptionsProperty()
    {
        return SourceExclusion::getOptions();
    }

    public function getAvailableAlertConditionsProperty()
    {
        return AlertCondition::where('is_active', true)
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn($condition) => [$condition->id => $condition->name]);
    }

    /**
     * Get sources not already linked to the selected category.
     */
    public function getAvailableSourcesProperty()
    {
        $user = Auth::user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        $allServiceSources = Source::when($this->serviceFilter && $isSuperAdmin, function ($query) {
            $query->where('service_id', $this->serviceFilter);
        })
            ->when(!$isSuperAdmin, function ($query) use ($user) {
                $query->where('service_id', $user->service_id);
            })
            ->orderBy('name')
            ->get();

        $associatedSourceIds = $this->selectedCategorySources ?? [];

        return $allServiceSources
            ->reject(fn($source) => in_array($source->id, $associatedSourceIds))
            ->unique('id')
            ->mapWithKeys(fn($source) => [$source->id => $source->name]);
    }


    public function updatingSearch()
    {
        $this->resetPage();
    }
    public function updatingCategoryFilter()
    {
        $this->resetPage();
    }
    public function updatingStatusFilter()
    {
        $this->resetPage();
    }
    public function updatingServiceFilter()
    {
        $this->resetPage();
    }

    /**
     * Triggered when category changes — refresh sources list.
     */
    public function updatedCategoryId($value)
    {
        $this->sources = [];
        $this->selectedCategorySources = $value
            ? Category::with('sources')->find($value)?->sources->pluck('id')->toArray() ?? []
            : [];

        // Refresh the sources multi-select with new available options
        $this->dispatch('refreshChoices', id: 'sources', options: $this->availableSources);
    }

    public function mount()
    {
        $this->authorize('keyword.view');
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
    }

    public function openModal($keywordId = null)
    {
        $this->resetForm();

        if ($keywordId) {
            $this->authorize('keyword.edit');
            $this->editMode = true;
            $this->keywordId = $keywordId;
            $this->loadKeyword($keywordId);
        } else {
            $this->authorize('keyword.create');
            $this->editMode = false;
        }

        $this->showModal = true;
        $this->dispatch('showModal');
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetForm();
        $this->resetValidation();
    }

    private function resetForm()
    {
        $this->phrase = '';
        $this->category_id = '';
        $this->fetch_frequency = 'daily';
        $this->custom_frequency_hours = null;
        $this->data_retention_months = 9;
        $this->geographic_focus = [];
        $this->languages = [];
        $this->source_preferences = [];
        $this->source_exclusions = [];
        $this->alert_conditions = [];
        $this->is_active = true;
        $this->sources = [];
        $this->selectedCategorySources = [];
    }

    private function loadKeyword($keywordId)
    {
        $keyword = Keyword::with(['alertConditions', 'sources', 'category.sources'])->findOrFail($keywordId);

        $this->phrase = $keyword->phrase;
        $this->category_id = $keyword->category_id;
        $this->fetch_frequency = $keyword->fetch_frequency;
        $this->custom_frequency_hours = $keyword->custom_frequency_hours;
        $this->data_retention_months = $keyword->data_retention_months;
        $this->geographic_focus = $keyword->geographic_focus ?? [];
        $this->languages = $keyword->languages ?? [];
        $this->source_preferences = $keyword->source_preferences ?? [];
        $this->source_exclusions = $keyword->source_exclusions ?? [];
        $this->alert_conditions = $keyword->alertConditions->pluck('id')->toArray();
        $this->is_active = $keyword->is_active;
        $this->sources = $keyword->sources->pluck('id')->toArray();

        $this->selectedCategorySources = $keyword->category
            ? $keyword->category->sources->pluck('id')->toArray()
            : [];
    }

    public function save()
    {
        $this->editMode
            ? $this->authorize('keyword.edit')
            : $this->authorize('keyword.create');

        // Validate the form data
        $this->validate();


        try {
            
            $keywordData = [
                'phrase' => $this->phrase,
                'category_id' => $this->category_id,
                'fetch_frequency' => $this->fetch_frequency,
                'custom_frequency_hours' => $this->custom_frequency_hours,
                'data_retention_months' => $this->data_retention_months,
                'geographic_focus' => $this->geographic_focus,
                'languages' => $this->languages,
                'source_preferences' => $this->source_preferences,
                'source_exclusions' => $this->source_exclusions,
                'is_active' => $this->is_active,
            ];

            DB::transaction(function () use ($keywordData) {
                if ($this->editMode) {
                    $keyword = Keyword::findOrFail($this->keywordId);
                    $keyword->update($keywordData);
                } else {
                    $keywordData['created_by'] = Auth::id();
                    $keywordData['service_id'] = Auth::user()->service_id;
                    $keyword = Keyword::create($keywordData);
                    $this->keywordId = $keyword->id;
                }

                $keyword->alertConditions()->sync($this->alert_conditions);
                $keyword->sources()->sync($this->sources);

                $message = $this->editMode ? __('admin.keyword_updated_success') : __('admin.keyword_created_success');
                $this->dispatch('showToast', message: $message, type: 'success');
            });

            $this->closeModal();

        } catch (\Exception $e) {
            Log::error('Error saving keyword: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'data' => [
                    'phrase' => $this->phrase,
                    'category_id' => $this->category_id,
                    'geographic_focus' => $this->geographic_focus,
                    'languages' => $this->languages,
                ]
            ]);
            $this->dispatch('showToast', message: __('admin.error_occurred', ['error' => $e->getMessage()]), type: 'danger');
        }
    }

    public function toggleStatus($keywordId)
    {
        $this->authorize('keyword.edit');
        $keyword = Keyword::findOrFail($keywordId);
        $keyword->update(['is_active' => !$keyword->is_active]);

        $status = $keyword->is_active ? 'activated' : 'deactivated';
        $this->dispatch('showToast', message: __('admin.keyword_status_changed', ['status' => $status]), type: 'success');
    }

    #[On('delete')]
    public function delete($id)
    {
        $this->authorize('keyword.delete');
        $keyword = Keyword::findOrFail($id);
        $keyword->alertConditions()->detach();
        $keyword->sources()->detach();
        $keyword->delete();

        $this->dispatch('showToast', message: __('admin.keyword_deleted_success'), type: 'success');
    }

    public function startCrawl($keywordId)
    {
        $this->authorize('keyword.crawl');

        try {
            $keyword = Keyword::findOrFail($keywordId);
            $crawlService = app(CrawlJobService::class);

            // Start crawl for this keyword
            $result = $crawlService->startBatchCrawl([$keyword->toArray()], []);

            if ($result['status'] === 'success') {
                $this->dispatch(
                    'showToast',
                    message: "Crawl started for keyword '{$keyword->phrase}'. Job ID: {$result['job_id']}",
                    type: 'success'
                );

                // Redirect to crawl jobs page
                return redirect()->route('jobs.management');
            } else {
                $this->dispatch(
                    'showToast',
                    message: "Failed to start crawl: {$result['message']}",
                    type: 'danger'
                );
            }

        } catch (\Exception $e) {
            $this->dispatch(
                'showToast',
                message: "Error starting crawl: {$e->getMessage()}",
                type: 'danger'
            );
        }
    }

    // toggleKeywordSelection method removed - now using wire:model.live

    public function toggleSelectAll()
    {
        $currentPageKeywordIds = $this->keywords->pluck('id')->toArray();
        
        // Check if all current page keywords are selected
        $allCurrentPageSelected = count(array_intersect($this->selectedKeywords, $currentPageKeywordIds)) === count($currentPageKeywordIds);
        
        if ($allCurrentPageSelected) {
            // Deselect all current page keywords
            $this->selectedKeywords = array_values(array_diff($this->selectedKeywords, $currentPageKeywordIds));
        } else {
            // Select all current page keywords (merge with existing selections)
            $this->selectedKeywords = array_values(array_unique(array_merge($this->selectedKeywords, $currentPageKeywordIds)));
        }
    }

    public function clearSelection()
    {
        $this->selectedKeywords = [];
    }

    // updatedSelectedKeywords method removed - no longer needed

    public function startBulkCrawl()
    {
        $this->authorize('keyword.crawl');

        if (empty($this->selectedKeywords)) {
            $this->dispatch(
                'showToast',
                message: 'Please select at least one keyword to crawl',
                type: 'warning'
            );
            return;
        }

        try {
            $keywords = Keyword::whereIn('id', $this->selectedKeywords)->get();
            $crawlService = app(CrawlJobService::class);

            // Start bulk crawl
            $result = $crawlService->startBatchCrawl($keywords->toArray(), []);

            if ($result['status'] === 'success') {
                $this->dispatch(
                    'showToast',
                    message: "Bulk crawl started for {count($keywords)} keywords. Job ID: {$result['job_id']}",
                    type: 'success'
                );

                // Clear selection
                $this->selectedKeywords = [];

                // Redirect to crawl jobs page
                return redirect()->route('jobs.management');
            } else {
                $this->dispatch(
                    'showToast',
                    message: "Failed to start bulk crawl: {$result['message']}",
                    type: 'danger'
                );
            }

        } catch (\Exception $e) {
            $this->dispatch(
                'showToast',
                message: "Error starting bulk crawl: {$e->getMessage()}",
                type: 'danger'
            );
        }
    }

    public function getKeywordsProperty()
    {
        $user = Auth::user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        return Keyword::with(['category']) // Only load category to speed up
            ->when(
                $this->search,
                fn($query) =>
                $query->where('phrase', 'like', '%' . $this->search . '%')
                    ->orWhere('id', 'like', '%' . $this->search . '%')
            )
            ->when(
                $this->categoryFilter,
                fn($query) =>
                $query->where('category_id', $this->categoryFilter)
            )
            ->when(
                $this->statusFilter !== '',
                fn($query) =>
                $query->where('is_active', $this->statusFilter)
            )
            ->when(
                $this->serviceFilter && $isSuperAdmin,
                fn($query) =>
                $query->where('service_id', $this->serviceFilter)
            )
            ->when(!$isSuperAdmin, function ($query) use ($user) {
                return $query->where('service_id', $user->service_id);
            })
            // ->orderBy($this->sortBy, $this->sortDirection)
            ->paginate($this->perPage);
    }


    public function getCategoriesProperty()
    {
        $user = Auth::user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        return Category::active()
            ->when(
                $this->serviceFilter && $isSuperAdmin,
                fn($query) =>
                $query->where('service_id', $this->serviceFilter)
            )
            ->when(!$isSuperAdmin, function ($query) use ($user) {
                return $query->where('service_id', $user->service_id);
            })
            ->orderBy('name')
            ->get();
    }

    public function getServicesProperty()
    {
        return Auth::user()->hasRole('Super Admin')
            ? \App\Models\Service::active()->orderBy('name')->get()
            : collect();
    }

    #[Layout('components.layouts.app')]
    #[Title('Manage Keywords')]
    public function render()
    {
        Log::info('Rendering Keywords Index component');

        $breadcrumbs = [
            ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard')],
            ['label' => __('app.breadcrumb.administration'), 'url' => route('admin.keywords.management')],
            ['label' => __('app.breadcrumb.keywords')],
        ];

        return view('livewire.admin.keywords.index', [
            'keywords' => $this->keywords,
            'categories' => $this->categories,
            'availableAlertConditions' => $this->availableAlertConditions,
            'availableSources' => $this->availableSources,
            'services' => $this->services,
            'isSuperAdmin' => Auth::user()->hasRole('Super Admin'),
        ])->layout('components.layouts.app', [
                    'breadcrumbs' => $breadcrumbs,
                ]);
    }
}