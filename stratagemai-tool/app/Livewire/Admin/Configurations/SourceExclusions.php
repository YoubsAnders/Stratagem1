<?php

namespace App\Livewire\Admin\Configurations;

use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use App\Models\SourceExclusion;
use Illuminate\Support\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class SourceExclusions extends Component
{
    use WithPagination, AuthorizesRequests;

    // Modal state
    public $showModal = false;
    public $editMode = false;
    public $exclusionId = null;

    // Form fields
    public $exclusionName = '';
    public $exclusionType = '';
    public $exclusionPattern = '';
    public $exclusionReason = '';
    public $exclusionActive = true;

    // Filters
    public $search = '';
    public $typeFilter = '';
    public $statusFilter = '';
    public $serviceFilter = '';
    public $sortBy = 'name';
    public $sortDirection = 'asc';
    public $perPage = 10;

    protected $rules = [
        'exclusionName' => 'required|string|max:255',
        'exclusionType' => 'required|string',
        'exclusionPattern' => 'required|string|max:500',
        'exclusionReason' => 'nullable|string|max:1000',
        'exclusionActive' => 'boolean',
    ];

    public function mount()
    {
        $this->authorize('source_exclusion.view');
        $this->exclusionActive = true;
    }

    public function openModal($exclusionId = null)
    {
        if ($exclusionId) {
            $this->authorize('source_exclusion.edit');
        } else {
            $this->authorize('source_exclusion.create');
        }

        $this->resetForm();
        $this->exclusionId = $exclusionId;
        $this->editMode = !is_null($exclusionId);

        if ($this->editMode) {
            $this->loadExclusion($exclusionId);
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
        $this->exclusionName = '';
        $this->exclusionType = '';
        $this->exclusionPattern = '';
        $this->exclusionReason = '';
        $this->exclusionActive = true;
        $this->exclusionId = null;
        $this->editMode = false;
        $this->resetValidation();
    }

    public function save()
    {
        if ($this->editMode) {
            $this->authorize('source_exclusion.edit');
        } else {
            $this->authorize('source_exclusion.create');
        }

        $this->validate();

        $validatedData = $this->validate();

        if ($this->editMode) {
            $this->authorize('source_exclusion.edit');
            $exclusion = SourceExclusion::findOrFail($this->exclusionId);
            $exclusion->update($validatedData);
            $message = 'Exclusion updated successfully!';
        } else {
            $this->authorize('source_exclusion.create');
            SourceExclusion::create($validatedData);
            $message = 'Exclusion created successfully!';
        }

        $this->closeModal();
        $this->dispatch('showToast', message: $message, type: 'success');
    }

    #[On('delete')]
    public function delete($exclusionId)
    {
        $this->authorize('source_exclusion.delete');
        $exclusion = SourceExclusion::findOrFail($exclusionId);

        if (!$exclusion) {
            $this->dispatch('showToast', message: 'Exclusion not found.', type: 'error');
            return;
        }

        $exclusion->delete();
        $this->dispatch('showToast', message: 'Exclusion deleted successfully!', type: 'success');
    }

    public function toggleStatus($exclusionId)
    {
        $this->authorize('source_exclusion.edit');
        $exclusion = SourceExclusion::findOrFail($exclusionId);

        if ($exclusion) {
            $exclusion->update(['is_active' => !$exclusion->is_active]);
            $status = $exclusion->is_active ? 'activated' : 'deactivated';
            $this->dispatch('showToast', message: "Exclusion {$status} successfully!", type: 'success');
        } else {
            $this->dispatch('showToast', message: 'Exclusion not found.', type: 'error');
        }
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

    private function loadExclusion($exclusionId)
    {
        $exclusion = SourceExclusion::findOrFail($exclusionId);

        $this->exclusionName = $exclusion->name;
        $this->exclusionType = $exclusion->type;
        $this->exclusionPattern = $exclusion->pattern;
        $this->exclusionReason = $exclusion->reason;
        $this->exclusionActive = $exclusion->is_active;
    }


    private function getExclusionTypes()
    {
        // Mock data for exclusion types
        return collect([
            (object) ['id' => 'domain', 'name' => 'Domain'],
            (object) ['id' => 'path', 'name' => 'Path'],
            (object) ['id' => 'url', 'name' => 'URL'],
            (object) ['id' => 'keyword', 'name' => 'Keyword'],
        ]);
    }

    public function render()
    {
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        $exclusions = SourceExclusion::query()
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('pattern', 'like', '%' . $this->search . '%')
                        ->orWhere('reason', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->typeFilter, function ($query) {
                $query->where('type', $this->typeFilter);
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
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z'],
            ['label' => 'Configurations', 'url' => route('admin.configurations.source-exclusions')],
            ['label' => 'Sources exclusions'],
        ];

        return view('livewire.admin.configurations.source-exclusions.index', [
            'exclusions' => $exclusions,
            'exclusionTypes' => $this->getExclusionTypes(),
            'services' => $services,
            'isSuperAdmin' => $isSuperAdmin,
        ])->layout('components.layouts.app', [
                    'breadcrumbs' => $breadcrumbs,
                ]);
    }
}
