<?php

namespace App\Livewire\Admin\Configurations;

use Livewire\Component;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use App\Models\SourceCategory;
use Livewire\Attributes\Layout;
use App\Models\SourcePreference;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class SourcePreferences extends Component
{
    use WithPagination, AuthorizesRequests;

    protected $paginationTheme = 'bootstrap';

    // Modal state
    public $showModal = false;
    public $editMode = false;
    public $sourceId = null;

    // Form fields
    public $source_name = '';
    public $source_url = '';
    public $source_category_id = '';
    public $source_description = '';
    public $is_active = true;
    public $code = '';

    // Filters
    public $search = '';
    public $categoryFilter = '';
    public $statusFilter = '';
    public $serviceFilter = '';
    public $sortBy = 'source_name';
    public $sortDirection = 'asc';
    public $perPage = 10;

    protected $rules = [
        'code' => 'nullable|string|max:50|unique:source_preferences,code',
        'source_name' => 'required|string|max:255|unique:source_preferences,source_name',
        'source_url' => 'required|url|max:255|unique:source_preferences,source_url',
        'source_category_id' => 'required|exists:source_categories,id',
        'source_description' => 'nullable|string|max:1000',
        'is_active' => 'boolean',
    ];

    public function mount()
    {
        $this->authorize('source_preference.view');
    }

    public function openModal($sourceId = null)
    {
        if ($sourceId) {
            $this->authorize('source_preference.edit');
            $this->rules['source_name'] = 'required|string|max:255|unique:source_preferences,source_name,'.$sourceId;
            $this->rules['source_url'] = 'required|url|max:255|unique:source_preferences,source_url,'.$sourceId;
        } else {
            $this->authorize('source_preference.create');
        }

        $this->resetForm();
        $this->sourceId = $sourceId;
        $this->editMode = !is_null($sourceId);
        
        if ($this->editMode) {
            $this->loadSource($sourceId);
        }
        
        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetForm();
    }

    public function resetForm()
    {
        $this->reset([
            'source_name',
            'source_url',
            'source_category_id',
            'source_description',
            'is_active',
            'sourceId',
            'editMode'
        ]);
        $this->resetValidation();
        $this->is_active = true;
    }

    public function save()
    {
        $validatedData = $this->validate();

        if ($this->editMode) {
            $this->authorize('source_preference.edit');
            $source = SourcePreference::findOrFail($this->sourceId);
            $source->update($validatedData);
            $message = 'Source updated successfully!';
        } else {
            $this->authorize('source_preference.create');

            if (empty($validatedData['code'])) {
                $validatedData['code'] = $this->generateUniqueCode($validatedData['source_name']);
            }

            SourcePreference::create($validatedData);
            $message = 'Source created successfully!';
        }

        $this->closeModal();
        $this->dispatch('showToast', message: $message, type: 'success');
    }

    #[On('delete')]
    public function delete($sourceId)
    {
        $this->authorize('source_preference.delete');

        $source = SourcePreference::findOrFail($sourceId);
        $source->delete();

        $this->dispatch('showToast', message: 'Source deleted successfully!', type: 'success');
    }

    public function toggleStatus($sourceId)
    {
        $this->authorize('source_preference.edit');

        $source = SourcePreference::findOrFail($sourceId);
        $source->update(['is_active' => !$source->is_active]);

        $status = $source->is_active ? 'activated' : 'deactivated';
        $this->dispatch('showToast', message: "Source {$status} successfully!", type: 'success');
    }

    public function updatingServiceFilter()
    {
        $this->resetPage();
    }

    public function sortBy($column)
    {
        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }
    }

    private function loadSource($sourceId)
    {
        $source = SourcePreference::findOrFail($sourceId);
        
        $this->source_name = $source->source_name;
        $this->source_url = $source->source_url;
        $this->source_category_id = $source->source_category_id;
        $this->source_description = $source->source_description;
        $this->is_active = $source->is_active;
    }

    private function generateUniqueCode($sourceName)
    {
        $baseCode = Str::slug($sourceName);
        $code = $baseCode;
        $counter = 1;

        // Check if code exists and increment counter until we find a unique one
        while (SourcePreference::where('code', $code)->exists()) {
            $code = $baseCode . '-' . $counter;
            $counter++;
        }

        return $code;
    }

    #[Layout('components.layouts.app')]
    public function render()
    {
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        $sources = SourcePreference::query()
            ->with('category')
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('source_name', 'like', '%' . $this->search . '%')
                        ->orWhere('source_url', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->categoryFilter, function ($query) {
                $query->where('source_category_id', $this->categoryFilter);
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

        $categories = SourceCategory::orderBy('name')->get();
        
        $services = $isSuperAdmin 
            ? \App\Models\Service::active()->orderBy('name')->get()
            : collect();

        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z'],
            ['label' => 'Configurations', 'url' => route('admin.configurations.source-preferences')],
            ['label' => 'Source Preferences'],
        ];

        return view('livewire.admin.configurations.source-preferences.index', [
            'sources' => $sources,
            'categories' => $categories,
            'services' => $services,
            'isSuperAdmin' => $isSuperAdmin,
        ])->layout('components.layouts.app', [
            'breadcrumbs' => $breadcrumbs,
        ]);
    }
}
