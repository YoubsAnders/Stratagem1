<?php

namespace App\Livewire\Admin\Configurations;

use Livewire\Component;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use App\Models\AlertCondition;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Log;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class AlertConditions extends Component
{
    use WithPagination, AuthorizesRequests;
    protected $paginationTheme = 'bootstrap';

    public $showModal = false;
    public $editMode = false;
    public $conditionId;

    // Form fields
    public $name;
    public $description;
    public $condition_type;
    public $condition_parameters = [];
    public $threshold_type = 'none';
    public $threshold_value;
    public $time_window_minutes;
    public $severity = 'medium';
    public $notification_channels = [];
    public $cooldown_minutes = 0;
    public $is_active = true;
    public $must_match_all = false;

    // Filters
    public $search = '';
    public $conditionTypeFilter = '';
    public $severityFilter = '';
    public $statusFilter = '';
    public $serviceFilter = '';
    public $perPage = 10;

    // Sorting
    public $sortBy = 'name';
    public $sortDirection = 'asc';

    protected $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string',
        'condition_type' => 'required|in:sentiment,entity,topic,keyword,combination,metadata',
        'condition_parameters' => 'required|array',
        'threshold_type' => 'required|in:none,occurrence,percentage,time_window,count',
        'threshold_value' => 'nullable|numeric',
        'time_window_minutes' => 'nullable|integer|min:1',
        'severity' => 'required|in:low,medium,high,critical',
        'cooldown_minutes' => 'nullable|integer|min:0',
        'is_active' => 'boolean',
        'must_match_all' => 'boolean',
    ];

    protected $listeners = ['refreshComponent' => '$refresh'];

    public function mount()
    {
        $this->authorize('alert_conditions.view');
    }

    public function updateConditionParameters()
    {
        // Reset parameters when condition type changes
        $this->condition_parameters = $this->getDefaultParametersForType($this->condition_type);
    }

    protected function getDefaultParametersForType($type)
    {
        return match ($type) {
            'sentiment' => [
                'sentiment' => 'negative',
                'min_score' => -0.5
            ],
            'entity' => [
                'entity_type' => 'ORGANIZATION',
                'entity_name' => '',
                'match_type' => 'partial'
            ],
            'topic' => [
                'topics' => '',
                'match_all' => false
            ],
            'keyword' => [
                'keywords' => '',
                'match_type' => 'partial',
                'case_sensitive' => false
            ],
            'metadata' => [
                'field' => 'content_type',
                'value' => [],
                'operator' => 'in'
            ],
            'combination' => [
                'conditions' => []
            ],
            default => []
        };
    }

    public function openModal($id = null)
    {
        if ($id) {
            $this->authorize('alert_conditions.edit');
        } else {
            $this->authorize('alert_conditions.create');
        }

        $this->resetValidation();
        $this->resetFormFields();

        if ($id) {
            $this->editMode = true;
            $this->conditionId = $id;
            $condition = AlertCondition::find($id);

            if (!$condition) {
                $this->dispatch('showToast', message: 'Alert condition not found.', type: 'error');
                $this->closeModal();
                return;
            }

            $this->name = $condition->name;
            $this->description = $condition->description;
            $this->condition_type = $condition->condition_type;
            $this->condition_parameters = $condition->condition_parameters ?? $this->getDefaultParametersForType($condition->condition_type);
            $this->threshold_type = $condition->threshold_type;
            $this->threshold_value = $condition->threshold_value;
            $this->time_window_minutes = $condition->time_window_minutes;
            $this->severity = $condition->severity;
            $this->cooldown_minutes = $condition->cooldown_minutes;
            $this->is_active = $condition->is_active;
            $this->must_match_all = $condition->must_match_all ?? false;

        } else {
            $this->editMode = false;
            $this->is_active = true;
            $this->condition_parameters = $this->getDefaultParametersForType($this->condition_type);
        }

        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetFormFields();
        $this->resetValidation();
    }

    protected function resetFormFields()
    {
        $this->reset([
            'name',
            'description',
            'condition_type',
            'condition_parameters',
            'threshold_type',
            'threshold_value',
            'time_window_minutes',
            'severity',
            'cooldown_minutes',
            'is_active',
            'must_match_all',
            'conditionId',
            'editMode'
        ]);
    }

    public function save()
    {
     $this->validate();

       try {
            $data = [
                'name' => $this->name,
                'description' => $this->description,
                'condition_type' => $this->condition_type,
                'condition_parameters' => $this->condition_parameters,
                'threshold_type' => $this->threshold_type,
                'threshold_value' => $this->threshold_value,
                'time_window_minutes' => $this->time_window_minutes,
                'severity' => $this->severity,
                'notification_channels' => $this->notification_channels,
                'cooldown_minutes' => $this->cooldown_minutes,
                'is_active' => $this->is_active,
                'must_match_all' => $this->must_match_all,
            ];

            if ($this->editMode) {
                 $this->authorize('alert_conditions.edit');
                $condition = AlertCondition::find($this->conditionId);
                $condition->update($data);
                $message = 'Alert condition updated successfully!';
            } else {
                $this->authorize('alert_conditions.create');
                AlertCondition::create($data);
                $message = 'Alert condition created successfully!';
            }

            $this->closeModal();
            $this->dispatch('showToast', message: $message, type: 'success');
        } catch (\Exception $e) {
            Log::error("Error saving alert condition: " . $e->getMessage());
            $this->dispatch('showToast', message: 'Error saving condition: ' . $e->getMessage(), type: 'info');
        }
    }

    public function toggleStatus($id)
    {
        $this->authorize('alert_conditions.edit');
        $condition = AlertCondition::find($id);

        if (!$condition) {
            $this->dispatch('showToast', message: 'Alert condition not found.', type: 'error');
            return;
        }

        $condition->update(['is_active' => !$condition->is_active]);
        $status = $condition->is_active ? 'activated' : 'deactivated';
        $this->dispatch('showToast', message: "Alert condition {$status} successfully!", type: 'success');
    }

    #[On('delete')]
    public function delete($id)
    {
        $this->authorize('alert_conditions.delete');
        $condition = AlertCondition::find($id);

        if (!$condition) {
            $this->dispatch('showToast', message: 'Alert condition not found.', type: 'info');
            return;
        }

        $condition->delete();
        $this->dispatch('showToast', message: 'Alert condition deleted successfully!', type: 'success');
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

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingConditionTypeFilter()
    {
        $this->resetPage();
    }

    public function updatingSeverityFilter()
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

    public function getContentTypesProperty()
    {
        return [
            'news_article',
            'blog_post',
            'social_media',
            'press_release',
            'forum_post',
            'website_page',
            'video',
            'podcast',
            'other'
        ];
    }

    #[Layout('components.layouts.app')]
    public function render()
    {
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        $conditions = AlertCondition::query()
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('description', 'like', '%' . $this->search . '%');
            })
            ->when($this->conditionTypeFilter, function ($query) {
                $query->where('condition_type', $this->conditionTypeFilter);
            })
            ->when($this->severityFilter, function ($query) {
                $query->where('severity', $this->severityFilter);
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

        $services = $isSuperAdmin 
            ? \App\Models\Service::active()->orderBy('name')->get()
            : collect();

        $breadcrumbs = [
            ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard')],
            ['label' => __('app.breadcrumb.configurations'), 'url' => route('admin.configurations.alert-conditions')],
            ['label' => __('app.breadcrumb.alert_conditions')],
        ];

        return view('livewire.admin.configurations.alert-conditions.index', [
            'conditions' => $conditions,
            'contentTypes' => $this->contentTypes,
            'services' => $services,
            'isSuperAdmin' => $isSuperAdmin,
        ])->layout('components.layouts.app',[
            'breadcrumbs' => $breadcrumbs,
        ]);
    }
}
