<?php

namespace App\Livewire\Admin\Configurations;

use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use Livewire\Attributes\Title;
use App\Models\GeographicFocus;
use Livewire\Attributes\Layout;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class GeographicFocuses extends Component
{
    use WithPagination, AuthorizesRequests;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $statusFilter = '';
    public $serviceFilter = '';
    public $sortBy = 'sort_order';
    public $sortDirection = 'asc';

    // Form properties
    public $showModal = false;
    public $editMode = false;
    public $itemId;
    public $perPage = 10;

    public $code = '';
    public $name = '';
    public $description = '';
    public $is_active = true;
    public $sort_order = 0;

    protected $queryString = [
        'search' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'sortBy' => ['except' => 'sort_order'],
        'sortDirection' => ['except' => 'asc'],
    ];

    public function mount()
    {
        $this->authorize('geographic_focus.view');
    }

    protected $rules = [
        'code' => 'required|string|max:255',
        'name' => 'required|string|max:255',
        'description' => 'nullable|string',
        'is_active' => 'boolean',
        'sort_order' => 'required|integer|min:0',
    ];

    public function updatingSearch()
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

    public function sortBy($field)
    {
        if ($this->sortBy === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function openModal($itemId = null)
    {
        if ($itemId) {
            $this->authorize('geographic_focus.edit');
        } else {
            $this->authorize('geographic_focus.create');
        }

        $this->resetForm();
        
        if ($itemId) {
            $this->editMode = true;
            $this->itemId = $itemId;
            $this->loadItem($itemId);
        } else {
            $this->editMode = false;
        }
        
        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetForm();
        $this->resetValidation();
    }

    private function resetForm()
    {
        $this->code = '';
        $this->name = '';
        $this->description = '';
        $this->is_active = true;
        $this->sort_order = 0;
    }

    private function loadItem($itemId)
    {
        $item = GeographicFocus::findOrFail($itemId);
        
        $this->code = $item->code;
        $this->name = $item->name;
        $this->description = $item->description ?? '';
        $this->is_active = $item->is_active;
        $this->sort_order = $item->sort_order;
    }

    public function save()
    {
        if ($this->editMode) {
            $this->authorize('geographic_focus.edit');
        } else {
            $this->authorize('geographic_focus.create');
        }

        $this->validate();

        // Check for unique code
        $existingItem = GeographicFocus::where('code', $this->code)
            ->when($this->editMode, function ($query) {
                return $query->where('id', '!=', $this->itemId);
            })
            ->first();

        if ($existingItem) {
            $this->addError('code', __('admin.validation_code_taken'));
            return;
        }

        $data = [
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
        ];

        if ($this->editMode) {
            $item = GeographicFocus::findOrFail($this->itemId);
            $item->update($data);
            $this->dispatch('showToast', message: __('admin.geographic_focus_updated_success'), type: 'success');
        } else {
            GeographicFocus::create($data);
            $this->dispatch('showToast', message: __('admin.geographic_focus_created_success'), type: 'success');
        }

        $this->closeModal();
    }

    public function toggleStatus($itemId)
    {
        $this->authorize('geographic_focus.edit');
        $item = GeographicFocus::findOrFail($itemId);
        $item->update(['is_active' => !$item->is_active]);
        
        $status = $item->is_active ? 'activated' : 'deactivated';
        $this->dispatch('showToast', message: __('admin.geographic_focus_status_changed', ['status' => $status]), type: 'success');
    }

    #[On('delete')]
    public function delete($itemId)
    {
        $this->authorize('geographic_focus.delete');
        $item = GeographicFocus::findOrFail($itemId);
        $item->delete();
        
        $this->dispatch('showToast', message: __('admin.geographic_focus_deleted_success'), type: 'success');
    }

    public function getItemsProperty()
    {
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        return GeographicFocus::query()
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('code', 'like', '%' . $this->search . '%')
                      ->orWhere('description', 'like', '%' . $this->search . '%');
                });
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

    #[Layout('components.layouts.app')]
    #[Title('Geographic Focuses')]
    public function render()
    {
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');
        
        $services = $isSuperAdmin 
            ? \App\Models\Service::active()->orderBy('name')->get()
            : collect();

            $breadcrumbs = [
                ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard')],
                ['label' => __('app.breadcrumb.configurations'), 'url' => route('admin.configurations.geographic-focuses')],
                ['label' => __('app.breadcrumb.geographic_focuses')],
            ];

        return view('livewire.admin.configurations.geographic-focuses.index', [
            'items' => $this->items,
            'services' => $services,
            'isSuperAdmin' => $isSuperAdmin,
        ])->layout('components.layouts.app',[
            'breadcrumbs' => $breadcrumbs,
        ]);
    }
}
