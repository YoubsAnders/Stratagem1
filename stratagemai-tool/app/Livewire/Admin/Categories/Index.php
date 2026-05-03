<?php

namespace App\Livewire\Admin\Categories;

use Livewire\Component;
use App\Models\Category;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class Index extends Component
{
    use WithPagination, AuthorizesRequests;

    protected $paginationTheme = 'bootstrap';

    // Modal state
    public $showModal = false;
    public $editMode = false;
    public $categoryId = null;

    // Form fields
    public $name = '';
    public $description = '';
    public $color = '#3b82f6';
    public $icon = 'bi-tag';
    public $is_active = true;

    // Filters
    public $search = '';
    public $statusFilter = '';
    public $serviceFilter = '';
    public $sortBy = 'name';
    public $sortDirection = 'asc';

    public $perPage = 10;

    protected $queryString = [
        'search' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'serviceFilter' => ['except' => ''],
        'sortBy' => ['except' => 'name'],
        'sortDirection' => ['except' => 'asc'],
    ];

    protected $rules = [
        'name' => 'required|string|max:255|unique:categories,name',
        'description' => 'nullable|string|max:500',
        'color' => 'required|string|regex:/^#[0-9A-Fa-f]{6}$/',
        'icon' => 'required|string|max:50',
        'is_active' => 'boolean',
    ];


    public function mount()
    {
        $this->authorize('category.view');
        $this->is_active = true;
    }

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

    public function openModal($categoryId = null)
    {
        if ($categoryId) {
            $this->authorize('category.edit');
        } else {
            $this->authorize('category.create');
        }

        $this->resetForm();
        $this->categoryId = $categoryId;
        $this->editMode = !is_null($categoryId);
        
        if ($this->editMode) {
            $this->loadCategory($categoryId);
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
        $this->name = '';
        $this->description = '';
        $this->color = '#3b82f6';
        $this->icon = 'bi-tag';
        $this->is_active = true;
        $this->categoryId = null;
        $this->editMode = false;
        $this->resetValidation();
    }

    private function loadCategory($categoryId)
    {
        $category = Category::findOrFail($categoryId);
        
        $this->name = $category->name;
        $this->description = $category->description;
        $this->color = $category->color;
        $this->icon = $category->icon ?? 'bi-tag';
        $this->is_active = $category->is_active;
    }

    public function save()
    {
        if ($this->editMode) {
            $this->authorize('category.edit');
            $this->rules['name'] = 'required|string|max:255|unique:categories,name,' . $this->categoryId;
        } else {
            $this->authorize('category.create');
        }

        $this->validate();

        $data = [
            'name' => $this->name,
            'description' => $this->description,
            'color' => $this->color,
            'icon' => $this->icon,
            'is_active' => $this->is_active,
        ];

        if ($this->editMode) {
            $category = Category::findOrFail($this->categoryId);
            $category->update($data);
            $this->dispatch('showToast', message: __('admin.category_updated_success'), type: 'success');
        } else {
            $data['created_by'] = auth()->id();
            $data['service_id'] = auth()->user()->service_id;
            Category::create($data);
            $this->dispatch('showToast', message: __('admin.category_created_success'), type: 'success');
        }

        $this->closeModal();
    }

    #[On('delete')]
    public function delete($id)
    {
        $this->authorize('category.delete');
        $category = Category::findOrFail($id);
        
        // Check if category is being used
        $keywordCount = $category->keywords()->count();
        $competitorCount = $category->competitors()->count();
        
        if ($keywordCount > 0 || $competitorCount > 0) {
            $this->dispatch('showToast', message: __('admin.cannot_delete_category_in_use', ['keywords' => $keywordCount, 'competitors' => $competitorCount]), type: 'error');
            return;
        }

        $category->delete();
        $this->dispatch('showToast', message: __('admin.category_deleted_success'), type: 'success');
    }

    public function toggleStatus($categoryId)
    {
        $this->authorize('category.edit');
        $category = Category::findOrFail($categoryId);
        $category->update(['is_active' => !$category->is_active]);
        
        $status = $category->is_active ? 'activated' : 'deactivated';
        $this->dispatch('showToast', message: __('admin.category_status_changed', ['status' => $status]), type: 'success');
    }

    public function getServicesProperty()
    {
        return auth()->user()->hasRole('Super Admin') 
            ? \App\Models\Service::active()->orderBy('name')->get()
            : collect();
    }

    public function render()
    {
        $breadcrumbs = [
            ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard')],
            ['label' => __('app.breadcrumb.administration'), 'url' => route('admin.categories.management')],
            ['label' => __('app.breadcrumb.categories')],
        ];

        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('Super Admin');
        
        $categories = Category::withCount(['keywords', 'competitors'])
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('description', 'like', '%' . $this->search . '%');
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

        return view('livewire.admin.categories.category-management', [
            'categories' => $categories,
            'services' => $this->services,
            'isSuperAdmin' => $isSuperAdmin,
        ])->layout('components.layouts.app',[
            'breadcrumbs' => $breadcrumbs,
        ]);
    }
}
