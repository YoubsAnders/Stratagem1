<?php

namespace App\Livewire\Admin\Configurations;

use Livewire\Component;
use App\Models\Language;
use Livewire\Attributes\On;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

#[Layout('components.layouts.app')]
class Languages extends Component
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
    public $languageId;

    public $code = '';
    public $name = '';
    public $native_name = '';
    public $is_active = true;
    public $sort_order = 0;

    public $perPage = 10;

    protected $queryString = [
        'search' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'sortBy' => ['except' => 'sort_order'],
        'sortDirection' => ['except' => 'asc'],
    ];

    public function mount()
    {
        $this->authorize('language.view');
    }

    protected $rules = [
        'code' => 'required|string|max:10|unique:languages,code',
        'name' => 'required|string|max:255',
        'native_name' => 'nullable|string|max:255',
        'is_active' => 'boolean',
        'sort_order' => 'integer|min:0',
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

    public function openModal($languageId = null)
    {
        if ($languageId) {
            $this->authorize('language.edit');
        } else {
            $this->authorize('language.create');
        }

        $this->resetForm();
        
        if ($languageId) {
            $this->editMode = true;
            $this->languageId = $languageId;
            $this->loadLanguage($languageId);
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
        $this->native_name = '';
        $this->is_active = true;
        $this->sort_order = 0;
    }

    private function loadLanguage($languageId)
    {
        $language = Language::findOrFail($languageId);
        
        $this->code = $language->code;
        $this->name = $language->name;
        $this->native_name = $language->native_name;
        $this->is_active = $language->is_active;
        $this->sort_order = $language->sort_order;
    }

    public function save()
    {
        if ($this->editMode) {
            $this->authorize('language.edit');
            $this->rules['code'] = 'required|string|max:10|unique:languages,code,' . $this->languageId;
        } else {
            $this->authorize('language.create');
        }

        $this->validate();

        $data = [
            'code' => $this->code,
            'name' => $this->name,
            'native_name' => $this->native_name,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
        ];

        if ($this->editMode) {
            $language = Language::findOrFail($this->languageId);
            $language->update($data);
            $this->dispatch('showToast', message: 'Language updated successfully!', type: 'success');
        } else {
            Language::create($data);
            $this->dispatch('showToast', message: 'Language created successfully!', type: 'success');
        }

        $this->closeModal();
    }

    public function toggleStatus($languageId)
    {
        $this->authorize('language.edit');
        $language = Language::findOrFail($languageId);
        $language->update(['is_active' => !$language->is_active]);
        
        $status = $language->is_active ? 'activated' : 'deactivated';
        $this->dispatch('showToast', message: "Language {$status} successfully!", type: 'success');
    }

    #[On('delete')]
    public function delete($languageId)
    {
        $this->authorize('language.delete');
        $language = Language::findOrFail($languageId);
        $language->delete();
        
        $this->dispatch('showToast', message: 'Language deleted successfully!', type: 'success');
    }

    public function getLanguagesProperty()
    {
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        return Language::query()
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('native_name', 'like', '%' . $this->search . '%')
                      ->orWhere('code', 'like', '%' . $this->search . '%');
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

    public function render()
    {
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');
        
        $services = $isSuperAdmin 
            ? \App\Models\Service::active()->orderBy('name')->get()
            : collect();

        $breadcrumbs = [
            ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard')],
            ['label' => __('app.breadcrumb.configurations'), 'url' => route('admin.configurations.languages')],
            ['label' => __('app.breadcrumb.languages')],
        ];

        return view('livewire.admin.configurations.languages.index', [
            'languages' => $this->languages,
            'services' => $services,
            'isSuperAdmin' => $isSuperAdmin,
        ])->layout('components.layouts.app',['breadcrumbs' => $breadcrumbs]); // Pass breadcrumbs to layout
    }
}
