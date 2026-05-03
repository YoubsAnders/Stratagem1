<?php

namespace App\Livewire\Admin\Sources;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\On;
use App\Models\Source;
use App\Models\Category;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Index extends Component
{
    use WithPagination, AuthorizesRequests;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $typeFilter = '';
    public $statusFilter = '';
    public $sortBy = 'created_at';
    public $sortDirection = 'desc';

    // Form properties for Source model
    public $showModal = false;
    public $editMode = false;
    public $sourceId;

    public $name = '';
    public $type = 'website';
    public $base_url = '';
    public $endpoint_path = '';
    public $api_key = '';
    public $auth_header = ['key' => '', 'value' => ''];
    public $max_results_per_source = 50;
    public $enable_javascript_rendering = false;
    public $target_elements_css_selectors = [];
    public $user_agent_pool = [];
    public $proxy_config = ['host' => '', 'port' => '', 'username' => '', 'password' => ''];
    public $crawl_depth_links = 1;
    public $include_url_patterns = [];
    public $exclude_url_patterns = [];
    public $rate_limit_ms = null;
    public $timeout_seconds = 30;
    public $is_active = true;

    public $selectedCategories = [];

    public $perPage = 10;

    public $serviceFilter = '';
    public function getServicesProperty()
    {
        return auth()->user()->hasRole('Super Admin')
            ? \App\Models\Service::active()->orderBy('name')->get()
            : collect();
    }

    public function getSocialPlatformOptionsProperty()
    {
        return [
            'twitter' => 'Twitter',
            'facebook' => 'Facebook',
            'instagram' => 'Instagram',
            'linkedin' => 'LinkedIn',
            'youtube' => 'YouTube',
            'tiktok' => 'TikTok',
            'reddit' => 'Reddit',
            'pinterest' => 'Pinterest',
            'snapchat' => 'Snapchat',
            'telegram' => 'Telegram',
            'medium' => 'Medium',
        ];
    }

    public function getCategoriesProperty()
    {

        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        return Category::when($this->serviceFilter && $isSuperAdmin, function ($query) {
            $query->where('service_id', $this->serviceFilter);
        })
        ->when(!$isSuperAdmin, function ($query) use ($user) {
            $query->where('service_id', $user->service_id);
        })
        ->orderBy('name')
        ->get()
        ->mapWithKeys(fn($category) => [$category->id => $category->name]);

    }



    protected $queryString = [
        'search' => ['except' => ''],
        'typeFilter' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'sortBy' => ['except' => 'created_at'],
        'sortDirection' => ['except' => 'desc'],
        'serviceFilter' => ['except' => ''],
    ];

    protected $rules = [
        'name' => 'required|string|max:255',
        'type' => 'required|in:web_scrape,news_api,rss_feed,social_media_api,api_integration,document_monitor',
        'base_url' => 'nullable|url|max:255',
        'endpoint_path' => 'nullable|string|max:255',
        'api_key' => 'nullable|string|max:255',
        'auth_header' => 'nullable|array',
        'auth_header.key' => 'nullable|string|max:255',
        'auth_header.value' => 'nullable|string|max:255',
        'max_results_per_source' => 'required|integer|min:1|max:1000',
        'enable_javascript_rendering' => 'boolean',
        'target_elements_css_selectors' => 'nullable|array',
        'target_elements_css_selectors.*' => 'nullable|string|max:255',
        'user_agent_pool' => 'nullable|array',
        'user_agent_pool.*' => 'nullable|string|max:255',
        'proxy_config' => 'nullable|array',
        'proxy_config.host' => 'nullable|string',
        'proxy_config.port' => 'nullable|integer',
        'proxy_config.username' => 'nullable|string',
        'proxy_config.password' => 'nullable|string',
        'crawl_depth_links' => 'required|integer|min:0|max:10',
        'include_url_patterns' => 'nullable|array',
        'include_url_patterns.*' => 'nullable|string|max:500',
        'exclude_url_patterns' => 'nullable|array',
        'exclude_url_patterns.*' => 'nullable|string|max:500',
        'rate_limit_ms' => 'nullable|integer|min:0',
        'timeout_seconds' => 'required|integer|min:1|max:300',
        'is_active' => 'boolean',
        'selectedCategories' => 'nullable|array',
        'selectedCategories.*' => 'exists:categories,id',
    ];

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

    public function updatingServiceFilter()
    {
        $this->resetPage();
    }

    public function mount()
    {
        $this->authorize('source.view');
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

    public function openModal($sourceId = null)
    {
        $this->resetForm();

        if ($sourceId) {
            $this->authorize('source.edit');
            $this->editMode = true;
            $this->sourceId = $sourceId;
            $this->loadSource($sourceId);
        } else {
            $this->authorize('source.create');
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
        $this->type = 'website';
        $this->base_url = '';
        $this->endpoint_path = '';
        $this->api_key = '';
        $this->auth_header = ['key' => '', 'value' => ''];
        $this->max_results_per_source = 50;
        $this->enable_javascript_rendering = false;
        $this->target_elements_css_selectors = [];
        $this->user_agent_pool = [];
        $this->proxy_config = ['host' => '', 'port' => '', 'username' => '', 'password' => ''];
        $this->crawl_depth_links = 1;
        $this->include_url_patterns = [];
        $this->exclude_url_patterns = [];
        $this->rate_limit_ms = null;
        $this->timeout_seconds = 30;
        $this->is_active = true;
        $this->selectedCategories = [];
    
    }

    private function loadSource($sourceId)
    {
        $source = Source::findOrFail($sourceId);

        $this->name = $source->name;
        $this->type = $source->type;
        $this->base_url = $source->base_url;
        $this->endpoint_path = $source->endpoint_path;
        $this->api_key = $source->api_key;
        $this->auth_header = $source->auth_header ?? ['key' => '', 'value' => ''];
        $this->max_results_per_source = $source->max_results_per_source;
        $this->enable_javascript_rendering = $source->enable_javascript_rendering;

        $this->target_elements_css_selectors = is_array($source->target_elements_css_selectors)
            ? implode("\n", $source->target_elements_css_selectors)
            : (Log::warning("target_elements_css_selectors for Source ID {$source->id} is not an array. Value: " . print_r($source->target_elements_css_selectors, true)) ?? '');

        $this->user_agent_pool = is_array($source->user_agent_pool)
            ? implode("\n", $source->user_agent_pool)
            : (Log::warning("user_agent_pool for Source ID {$source->id} is not an array. Value: " . print_r($source->user_agent_pool, true)) ?? '');

        $this->proxy_config = $source->proxy_config ?? ['host' => '', 'port' => '', 'username' => '', 'password' => ''];

        $this->crawl_depth_links = $source->crawl_depth_links;

        $this->include_url_patterns = is_array($source->include_url_patterns)
            ? implode("\n", $source->include_url_patterns)
            : (Log::warning("include_url_patterns for Source ID {$source->id} is not an array. Value: " . print_r($source->include_url_patterns, true)) ?? '');

        $this->exclude_url_patterns = is_array($source->exclude_url_patterns)
            ? implode("\n", $source->exclude_url_patterns)
            : (Log::warning("exclude_url_patterns for Source ID {$source->id} is not an array. Value: " . print_r($source->exclude_url_patterns, true)) ?? '');

        $this->rate_limit_ms = $source->rate_limit_ms;
        $this->timeout_seconds = $source->timeout_seconds;

        $this->is_active = $source->is_active;

        $this->selectedCategories = $source->categories->pluck('id',)->toArray();
      
    }

    public function save()
    {
        if ($this->editMode) {
            $this->authorize('source.edit');
        } else {
            $this->authorize('source.create');
        }

        $rules = $this->rules;
        if ($this->type === 'website') {
            $rules['base_url'] = 'required|url|max:255';
            $rules['endpoint_path'] = 'nullable';
        } elseif ($this->type === 'api') {
            $rules['base_url'] = 'required|url|max:255';
            $rules['endpoint_path'] = 'required|string|max:255';
        } elseif ($this->type === 'rss') {
            $rules['base_url'] = 'required|url|max:255';
            $rules['endpoint_path'] = 'nullable';
        } elseif ($this->type === 'social_media') {
            $rules['base_url'] = 'nullable|url|max:255';
            $rules['endpoint_path'] = 'nullable';
        }

        if (empty($this->auth_header['key']) && empty($this->auth_header['value'])) {
            $this->auth_header = ['key' => '', 'value' => ''];
        }
        if (empty($this->proxy_config['host']) && empty($this->proxy_config['port']) && empty($this->proxy_config['username']) && empty($this->proxy_config['value'])) {
            $this->proxy_config = ['host' => '', 'port' => '', 'username' => '', 'password' => ''];
        }


        $this->validate($rules);


        $sourceData = [
            'name' => $this->name,
            'type' => $this->type,
            'base_url' => $this->base_url,
            'endpoint_path' => $this->endpoint_path,
            'api_key' => $this->api_key,
            'auth_header' => array_filter($this->auth_header, fn($value) => $value !== null && $value !== ''),
            'max_results_per_source' => $this->max_results_per_source,
            'enable_javascript_rendering' => $this->enable_javascript_rendering,
            'target_elements_css_selectors' => array_filter(array_map('trim', explode("\n", $this->target_elements_css_selectors))),
            'user_agent_pool' => array_filter(array_map('trim', explode("\n", $this->user_agent_pool))),
            'proxy_config' => array_filter($this->proxy_config, fn($value) => $value !== null && $value !== ''),
            'crawl_depth_links' => $this->crawl_depth_links,
            'include_url_patterns' => array_filter(array_map('trim', explode("\n", $this->include_url_patterns))),
            'exclude_url_patterns' => array_filter(array_map('trim', explode("\n", $this->exclude_url_patterns))),
            'rate_limit_ms' => $this->rate_limit_ms,
            'timeout_seconds' => $this->timeout_seconds,
            'is_active' => $this->is_active,
  
        ];


        DB::transaction(function () use ($sourceData) {
            if ($this->editMode) {
                $source = Source::findOrFail($this->sourceId);
                $source->update($sourceData);
            } else {
                $sourceData['created_by'] = auth()->id();
                $sourceData['service_id'] = auth()->user()->service_id;
                $source = Source::create($sourceData);
                $this->sourceId = $source->id;
            }

            $source->categories()->sync($this->selectedCategories);

            $message = $this->editMode ? __('admin.source_updated_success') : __('admin.source_created_success');
            $this->dispatch('showToast', message: $message, type: 'success');
        });


        $this->closeModal();
    }

    public function toggleStatus($sourceId)
    {
        $this->authorize('source.edit');

        try {
            $source = Source::findOrFail($sourceId);
            $source->update(['is_active' => !$source->is_active]);

            $status = $source->is_active ? 'activated' : 'deactivated';
            $this->dispatch('showToast', message: __('admin.source_status_changed', ['status' => $status]), type: 'success');
        } catch (\Exception $e) {
            Log::error('Error toggling source status: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            $this->dispatch('showToast', message: __('admin.error_status_change', ['error' => $e->getMessage()]), type: 'error');
        }
    }

    public function checkReachability($sourceId)
    {
        $this->authorize('source.edit');

        try {
            $source = Source::findOrFail($sourceId);
            
            // Dispatch the reachability check job
            \App\Jobs\CheckSourceReachabilityJob::dispatch($source);
            
            $this->dispatch('showToast', message: __('admin.reachability_check_initiated'), type: 'info');
        } catch (\Exception $e) {
            Log::error('Error initiating reachability check: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            $this->dispatch('showToast', message: __('admin.error_reachability_check', ['error' => $e->getMessage()]), type: 'error');
        }
    }

    public function checkAllReachability()
    {
        $this->authorize('source.edit');

        try {
            // Get all active sources
            $sources = Source::where('is_active', true)->get();
            
            if ($sources->isEmpty()) {
                $this->dispatch('showToast', message: __('admin.no_active_sources_to_check'), type: 'warning');
                return;
            }

            // Dispatch the reachability check job for all sources
            \App\Jobs\CheckSourceReachabilityJob::dispatch();
            
            $this->dispatch('showToast', message: __('admin.bulk_reachability_check_initiated', ['count' => $sources->count()]), type: 'info');
        } catch (\Exception $e) {
            Log::error('Error initiating bulk reachability check: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            $this->dispatch('showToast', message: __('admin.error_bulk_reachability_check', ['error' => $e->getMessage()]), type: 'error');
        }
    }


    #[On('delete')]
    public function delete($sourceId)
    {
        $this->authorize('source.delete');

        $source = Source::findOrFail($sourceId);
        $source->categories()->detach();
        $source->delete();

        $this->dispatch('showToast', message: __('admin.source_deleted_success'), type: 'success');
    }

    public function getSourcesProperty()
    {
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        return Source::with('categories')
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('base_url', 'like', '%' . $this->search . '%')
                    ->orWhere('endpoint_path', 'like', '%' . $this->search . '%');
            })
            ->when($this->typeFilter, function ($query) {
                $query->where('type', $this->typeFilter);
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

    #[Layout('components.layouts.app')]
    #[Title('Manage Data Sources')]
    public function render()
    {
        $breadcrumbs = [
            ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard')],
            ['label' => __('app.breadcrumb.administration'), 'url' => route('admin.sources.management')],
            ['label' => __('app.breadcrumb.sources')],
        ];

        return view('livewire.admin.sources.index', [
            'sources' => $this->sources,
            'services' => $this->services,
            'isSuperAdmin' => auth()->user()->hasRole('Super Admin'),
            'categories' => $this->categories,
        ])->layout('components.layouts.app', ['breadcrumbs' => $breadcrumbs]);
    }
}
