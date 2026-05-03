<?php

namespace App\Livewire\Admin\Competitors;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\On;
use App\Models\Competitor;
use App\Models\Category;
use App\Models\AlertCondition;
use App\Services\CrawlJobService;
use App\Models\Source;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class Index extends Component
{
    use WithPagination, AuthorizesRequests;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $categoryFilter = '';
    public $relationshipFilter = '';
    public $statusFilter = '';
    public $serviceFilter = '';
    public $sortBy = 'created_at';
    public $sortDirection = 'desc';

    // Form properties
    public $showModal = false;
    public $editMode = false;
    public $competitorId;
    public $selectedCompetitors = [];

    public $name = '';
    public $relationship_type = 'competitor';
    public $website = '';
    public $fetch_frequency = 'daily';
    public $custom_frequency_hours = null;
    public $data_retention_months = 9;
    // Dynamic social media array: [['platform' => 'twitter', 'handle' => '@example'], ...]
    public $social_media_handles = [];
    public $key_products_services = '';
    public $industry = '';
    public $track_financial_info = false;
    public $key_personnel = '';
    public $alert_conditions = [];
    public $is_active = true;

    // Sources multi-select
    public $sources = [];

    public $perPage = 10;

    public function getAvailableAlertConditionsProperty()
    {
        return AlertCondition::where('is_active', true)
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn($condition) => [$condition->id => $condition->name]);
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

    public function getAvailableSourcesProperty()
    {
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        $excludedSourceIds = [];

        if ($this->categoryFilter) {
            $excludedSourceIds = DB::table('category_source')
                ->where('category_id', $this->categoryFilter)
                ->pluck('source_id')
                ->toArray();
        }

        return Source::when(
            $this->serviceFilter && $isSuperAdmin,
            fn($query) =>
            $query->where('service_id', $this->serviceFilter)
        )
            ->when(
                !$isSuperAdmin,
                fn($query) =>
                $query->where('service_id', $user->service_id)
            )
            ->when(
                count($excludedSourceIds) > 0,
                fn($query) =>
                $query->whereNotIn('id', $excludedSourceIds)
            )
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn($source) => [$source->id => $source->name]);
    }

    protected $queryString = [
        'search' => ['except' => ''],
        'categoryFilter' => ['except' => ''],
        'relationshipFilter' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'serviceFilter' => ['except' => ''],
        'sortBy' => ['except' => 'created_at'],
        'sortDirection' => ['except' => 'desc'],
    ];

    protected $rules = [
        'name' => 'required|string|max:255',
        'relationship_type' => 'required|in:competitor,partner',
        'website' => 'nullable|url|max:255',
        'categoryFilter' => 'required|exists:categories,id',
        'fetch_frequency' => 'required|in:hourly,daily,weekly,monthly,custom',
        'custom_frequency_hours' => 'nullable|integer|min:1|max:8760|required_if:fetch_frequency,custom',
        'data_retention_months' => 'required|integer|min:1|max:120',
        'social_media_handles' => 'nullable|array',
        'social_media_handles.*.platform' => 'required|string|in:twitter,linkedin,facebook,instagram,youtube,tiktok,snapchat,pinterest,reddit,discord',
        'social_media_handles.*.handle' => 'required|string|max:255',
        'key_products_services' => 'nullable|string',
        'industry' => 'nullable|string|max:255',
        'track_financial_info' => 'boolean',
        'key_personnel' => 'nullable|string',
        'alert_conditions' => 'nullable|array',
        'alert_conditions.*' => 'exists:alert_conditions,id',
        'is_active' => 'boolean',
        'sources' => 'nullable|array',
        'sources.*' => 'exists:sources,id',
    ];

    protected function messages()
    {
        return [
            'key_products_services.string' => __('admin.validation_key_products_string'),
            'key_personnel.string' => __('admin.validation_key_personnel_string'),
        ];
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter()
    {
        $this->resetPage();
    }

    public function updatingRelationshipFilter()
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

    public function mount()
    {
        $this->authorize('competitor.view');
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

    public function openModal($competitorId = null)
    {
        $this->resetForm();

        if ($competitorId) {
            $this->authorize('competitor.edit');
            $this->editMode = true;
            $this->competitorId = $competitorId;
            $this->loadCompetitor($competitorId);
        } else {
            $this->authorize('competitor.create');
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
        $this->name = '';
        $this->relationship_type = 'competitor';
        $this->website = '';
        $this->categoryFilter = '';
        $this->fetch_frequency = 'daily';
        $this->custom_frequency_hours = null;
        $this->data_retention_months = 9;
        $this->social_media_handles = [];
        $this->key_products_services = '';
        $this->industry = '';
        $this->track_financial_info = false;
        $this->key_personnel = '';
        $this->alert_conditions = [];
        $this->is_active = true;
        $this->sources = [];
    }

    private function loadCompetitor($competitorId)
    {
        $competitor = Competitor::with(['alertConditions', 'sources'])->findOrFail($competitorId);

        $this->name = $competitor->name;
        $this->relationship_type = $competitor->relationship_type;
        $this->website = $competitor->website;
        $this->categoryFilter = $competitor->category_id;
        $this->fetch_frequency = $competitor->fetch_frequency;
        $this->custom_frequency_hours = $competitor->custom_frequency_hours;
        $this->data_retention_months = $competitor->data_retention_months;
        // Load social media handles - convert from structured format to dynamic array
        $socialMediaData = $competitor->social_media_handles ?? [];
        $this->social_media_handles = [];

        if (is_array($socialMediaData) && !empty($socialMediaData)) {
            // Check if it's the new key-value format (e.g., ['twitter' => '@handle'])
            if (array_keys($socialMediaData) !== range(0, count($socialMediaData) - 1)) {
                // Convert key-value format to dynamic array format
                foreach ($socialMediaData as $platform => $handle) {
                    if (!empty($handle)) {
                        $this->social_media_handles[] = [
                            'platform' => $platform,
                            'handle' => $handle
                        ];
                    }
                }
            } else {
                // Already in dynamic array format or old string array format
                foreach ($socialMediaData as $item) {
                    if (is_array($item) && isset($item['platform']) && isset($item['handle'])) {
                        // Already in correct format
                        $this->social_media_handles[] = $item;
                    }
                }
            }
        }
        $this->key_products_services = is_array($competitor->key_products_services) ? implode("\n", $competitor->key_products_services) : ($competitor->key_products_services ?? '');
        $this->industry = $competitor->industry ?? '';
        $this->track_financial_info = $competitor->track_financial_info;
        $this->key_personnel = is_array($competitor->key_personnel) ? implode("\n", $competitor->key_personnel) : ($competitor->key_personnel ?? '');
        $this->alert_conditions = $competitor->alertConditions->pluck('id')->toArray();
        $this->is_active = $competitor->is_active;
        $this->sources = $competitor->sources->pluck('id')->toArray();
    }

    public function save()
    {
        if ($this->editMode) {
            $this->authorize('competitor.edit');
        } else {
            $this->authorize('competitor.create');
        }

        $this->validate();

        try {
           
            // Additional validation for crawler format
            if (!$this->validateCrawlerFormat()) {
                return;
            }

            $competitorData = [
                'name' => $this->name,
                'relationship_type' => $this->relationship_type,
                'website' => $this->website,
                'category_id' => $this->categoryFilter,
                'fetch_frequency' => $this->fetch_frequency,
                'custom_frequency_hours' => $this->custom_frequency_hours,
                'data_retention_months' => $this->data_retention_months,
                'social_media_handles' => $this->buildSocialMediaHandles(),
                'key_products_services' => $this->processArrayField($this->key_products_services),
                'industry' => $this->industry,
                'track_financial_info' => $this->track_financial_info,
                'key_personnel' => $this->processArrayField($this->key_personnel),
                'is_active' => $this->is_active,
            ];

            DB::transaction(function () use ($competitorData) {
                if ($this->editMode) {
                    $competitor = Competitor::findOrFail($this->competitorId);
                    $competitor->update($competitorData);
                } else {
                    $competitorData['created_by'] = auth()->id();
                    $competitorData['service_id'] = auth()->user()->service_id;
                    $competitor = Competitor::create($competitorData);
                    $this->competitorId = $competitor->id;
                }

                $competitor->alertConditions()->sync($this->alert_conditions);
                $competitor->sources()->sync($this->sources);

                $type = $competitor->relationship_type === 'competitor' ? 'Competitor' : 'Partner';
                $action = $this->editMode ? 'updated' : 'created';
                $this->dispatch('showToast', message: __('admin.entity_saved_successfully', ['type' => $type, 'action' => $action]), type: 'success');
            });

            $this->closeModal();
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Error saving competitor: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            $this->dispatch('showToast', message: __('admin.error_occurred', ['error' => $e->getMessage()]), type: 'danger');
        }
    }

    /**
     * Build the social media handles array from dynamic inputs
     */
    /**
     * Process array fields to ensure consistent format for crawler
     * This prevents the character splitting bug we experienced
     */
    private function processArrayField($value)
    {
        if (empty($value)) {
            return [];
        }

        // If it's already an array, process each item
        if (is_array($value)) {
            return array_filter(array_map('trim', $value));
        }

        // If it's a string, split by newlines and clean up
        $items = array_filter(array_map('trim', explode("\n", $value)));

        // Validate each item isn't empty after trimming
        $validItems = [];
        foreach ($items as $item) {
            if (!empty($item) && strlen($item) > 0) {
                $validItems[] = $item;
            }
        }

        return $validItems;
    }

    /**
     * Validate that array fields will be processed correctly by the crawler
     */
    private function validateCrawlerFormat()
    {
        $errors = [];

        // Check key_products_services
        $products = $this->processArrayField($this->key_products_services);
        foreach ($products as $product) {
            if (strlen($product) < 2) {
                $errors['key_products_services'] = 'Chaque produit/service doit contenir au moins 2 caractères pour éviter les faux positifs dans le crawler.';
                break;
            }
        }

        // Check key_personnel
        $personnel = $this->processArrayField($this->key_personnel);
        foreach ($personnel as $person) {
            if (strlen($person) < 2) {
                $errors['key_personnel'] = 'Chaque nom de personnel doit contenir au moins 2 caractères pour éviter les faux positifs dans le crawler.';
                break;
            }
        }

        if (!empty($errors)) {
            foreach ($errors as $field => $message) {
                $this->addError($field, $message);
            }
            return false;
        }

        return true;
    }

    private function buildSocialMediaHandles()
    {
        $socialMedia = [];

        if (!empty($this->social_media_handles)) {
            foreach ($this->social_media_handles as $item) {
                if (!empty($item['platform']) && !empty($item['handle'])) {
                    $socialMedia[$item['platform']] = trim($item['handle']);
                }
            }
        }

        return $socialMedia;
    }

    /**
     * Add a new social media entry
     */
    public function addSocialMedia()
    {
        $this->social_media_handles[] = [
            'platform' => '',
            'handle' => ''
        ];
    }

    /**
     * Remove a social media entry
     */
    public function removeSocialMedia($index)
    {
        unset($this->social_media_handles[$index]);
        $this->social_media_handles = array_values($this->social_media_handles); // Re-index array
    }

    /**
     * Get available social media platforms
     */
    public function getAvailablePlatformsProperty()
    {
        return [
            'twitter' => 'Twitter',
            'linkedin' => 'LinkedIn',
            'facebook' => 'Facebook',
            'instagram' => 'Instagram',
            'youtube' => 'YouTube',
            'tiktok' => 'TikTok',
            'snapchat' => 'Snapchat',
            'pinterest' => 'Pinterest',
            'reddit' => 'Reddit',
            'discord' => 'Discord'
        ];
    }

    public function toggleStatus($competitorId)
    {
        $this->authorize('competitor.edit');

        $competitor = Competitor::findOrFail($competitorId);
        $competitor->update(['is_active' => !$competitor->is_active]);

        $type = $competitor->relationship_type === 'competitor' ? 'Competitor' : 'Partner';
        $status = $competitor->is_active ? 'activated' : 'deactivated';
        $this->dispatch('showToast', message: __('admin.entity_status_changed', ['type' => $type, 'status' => $status]), type: 'success');
    }

    #[On('delete')]
    public function delete($competitorId)
    {
        $this->authorize('competitor.delete');

        $competitor = Competitor::findOrFail($competitorId);
        $competitor->alertConditions()->detach();
        $competitor->sources()->detach();
        $type = $competitor->relationship_type === 'competitor' ? 'Competitor' : 'Partner';
        $competitor->delete();

        $this->dispatch('showToast', message: __('admin.entity_deleted_successfully', ['type' => $type]), type: 'success');
    }

    public function startCrawl($competitorId)
    {
        $this->authorize('competitor.crawl');

        try {
            $competitor = Competitor::findOrFail($competitorId);
            $crawlService = app(CrawlJobService::class);

            // Start crawl for this competitor
            $result = $crawlService->startBatchCrawl([], [$competitor->toArray()]);

            if ($result['status'] === 'success') {
                $this->dispatch(
                    'showToast',
                    message: "Crawl started for {$competitor->relationship_type} '{$competitor->name}'. Job ID: {$result['job_id']}",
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

    // toggleCompetitorSelection method removed - now using wire:model.live

    public function toggleSelectAll()
    {
        $currentPageCompetitorIds = $this->competitors->pluck('id')->toArray();
        
        // Check if all current page competitors are selected
        $allCurrentPageSelected = count(array_intersect($this->selectedCompetitors, $currentPageCompetitorIds)) === count($currentPageCompetitorIds);
        
        if ($allCurrentPageSelected) {
            // Deselect all current page competitors
            $this->selectedCompetitors = array_values(array_diff($this->selectedCompetitors, $currentPageCompetitorIds));
        } else {
            // Select all current page competitors (merge with existing selections)
            $this->selectedCompetitors = array_values(array_unique(array_merge($this->selectedCompetitors, $currentPageCompetitorIds)));
        }
    }

    public function clearSelection()
    {
        $this->selectedCompetitors = [];
    }

    public function startBulkCrawl()
    {
        $this->authorize('competitor.crawl');

        if (empty($this->selectedCompetitors)) {
            $this->dispatch(
                'showToast',
                message: 'Please select at least one competitor to crawl',
                type: 'warning'
            );
            return;
        }

        try {
            $competitors = Competitor::whereIn('id', $this->selectedCompetitors)->get();
            $crawlService = app(CrawlJobService::class);

            // Start bulk crawl
            $result = $crawlService->startBatchCrawl([], $competitors->toArray());

            if ($result['status'] === 'success') {
                $this->dispatch(
                    'showToast',
                    message: "Bulk crawl started for {count($competitors)} competitors. Job ID: {$result['job_id']}",
                    type: 'success'
                );

                // Clear selection
                $this->selectedCompetitors = [];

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

    public function getCompetitorsProperty()
    {
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        return Competitor::with(['category', 'creator', 'alertConditions', 'sources'])
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('website', 'like', '%' . $this->search . '%')
                    ->orWhere('id', 'like', '%' . $this->search . '%')
                    ->orWhere('industry', 'like', '%' . $this->search . '%');
            })
            ->when($this->categoryFilter, function ($query) {
                $query->where('category_id', $this->categoryFilter);
            })
            ->when($this->relationshipFilter, function ($query) {
                $query->where('relationship_type', $this->relationshipFilter);
            })
            ->when($this->statusFilter !== '', function ($query) {
                $query->where('is_active', $this->statusFilter);
            })
            ->when($this->serviceFilter && $isSuperAdmin, function ($query) {
                $query->where('service_id', $this->serviceFilter);
            })
            ->when(!$isSuperAdmin, function ($query) use ($user) {
                $query->where('service_id', $user->service_id);
            })
            ->orderBy($this->sortBy, $this->sortDirection)
            ->paginate($this->perPage);
    }

    public function getCategoriesProperty()
    {
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        return Category::active()
            ->when($this->serviceFilter && $isSuperAdmin, function ($query) {
                $query->where('service_id', $this->serviceFilter);
            })
            ->when(!$isSuperAdmin, function ($query) use ($user) {
                $query->where('service_id', $user->service_id);
            })
            ->orderBy('name')
            ->get();
    }

    public function getServicesProperty()
    {
        return auth()->user()->hasRole('Super Admin')
            ? \App\Models\Service::active()->orderBy('name')->get()
            : collect();
    }

    #[Layout('components.layouts.app')]
    #[Title('Manage Competitors & Partners')]
    public function render()
    {
        $breadcrumbs = [
            ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard')],
            ['label' => __('app.breadcrumb.administration'), 'url' => route('admin.competitors.management')],
            ['label' => __('app.breadcrumb.competitors')],
        ];
        return view('livewire.admin.competitors.index', [
            'competitors' => $this->competitors,
            'categories' => $this->categories,
            'availableAlertConditions' => $this->availableAlertConditions,
            'availableSources' => $this->availableSources,
            'services' => $this->services,
            'isSuperAdmin' => auth()->user()->hasRole('Super Admin'),
        ])->layout('components.layouts.app', [
                    'breadcrumbs' => $breadcrumbs,
                ]);
    }
}