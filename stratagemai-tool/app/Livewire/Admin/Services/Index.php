<?php

namespace App\Livewire\Admin\Services;

use App\Models\Service;
use App\Models\User;
use Livewire\Component;
use Livewire\Attributes\On; // Ensure this is imported
use Livewire\WithPagination;
use Livewire\Attributes\Title;
use Livewire\Attributes\Layout;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class Index extends Component
{
    use WithPagination, AuthorizesRequests;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $statusFilter = '';
    public $managerFilter = '';
    public $sortBy = 'created_at';
    public $sortDirection = 'desc';

    // Form properties
    public $showModal = false;
    public $editMode = false;
    public $serviceId;

    public $name = '';
    public $description = '';
    public $code = '';
    public $manager_id = '';
    public $is_active = true;

    public $perPage = 10;

    protected $queryString = [
        'search' => ['except' => ''],
        'statusFilter' => ['except' => ''],
        'managerFilter' => ['except' => ''],
        'sortBy' => ['except' => 'created_at'],
        'sortDirection' => ['except' => 'desc'],
    ];

    protected $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string|max:1000',
        'code' => 'required|string|max:10|unique:services,code', // Initial rule
        'manager_id' => 'nullable|exists:users,id',
        'is_active' => 'boolean',
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function updatingManagerFilter()
    {
        $this->resetPage();
    }

    public function mount()
    {
        $this->authorize('service.view');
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

    public function openModal($serviceId = null)
    {
        $this->resetForm(); // Ensure form is clean before opening

        if ($serviceId) {
            $this->authorize('service.edit');
            $this->editMode = true;
            $this->serviceId = $serviceId;
            $this->loadService($serviceId);
        } else {
            $this->authorize('service.create');
            $this->editMode = false;
        }

        $this->showModal = true;
        // Reset validation errors when opening modal
        $this->resetValidation();
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetForm();
        $this->resetValidation(); // Clear validation errors on close
    }

    private function resetForm()
    {
        $this->name = '';
        $this->description = '';
        $this->code = '';
        $this->manager_id = '';
        $this->is_active = true;
        $this->serviceId = null; // Important to clear for new entries after edit
    }

    private function loadService($serviceId)
    {
        $service = Service::with('manager')->findOrFail($serviceId);

        $this->name = $service->name;
        $this->description = $service->description;
        $this->code = $service->code;
        $this->manager_id = $service->manager_id;
        $this->is_active = $service->is_active;
    }

    public function save()
    {
        try {
            if ($this->editMode) {
                $this->authorize('service.edit');
                // Update validation rule for code uniqueness, ignoring current service's code
                $this->rules['code'] = 'required|string|max:10|unique:services,code,' . $this->serviceId;
            } else {
                $this->authorize('service.create');
                // Ensure code rule is unique for new creations
                $this->rules['code'] = 'required|string|max:10|unique:services,code';
            }

            $this->validate();

            $serviceData = [
                'name' => $this->name,
                'description' => $this->description,
                'code' => strtoupper($this->code),
                'manager_id' => $this->manager_id ?: null, // Store null if manager_id is empty
                'is_active' => $this->is_active,
            ];

            DB::transaction(function () use ($serviceData) {
                if ($this->editMode) {
                    $service = Service::findOrFail($this->serviceId);
                    $service->update($serviceData);
                } else {
                    $service = Service::create($serviceData);
                    $this->serviceId = $service->id; // Set serviceId for newly created service if needed
                }

                $message = $this->editMode ? __('admin.service_updated_success') : __('admin.service_created_success');
                $this->dispatch('showToast', message: $message, type: 'success');
            });

            $this->closeModal();
            $this->resetPage(); // Refresh pagination if items are added/removed/changed
        } catch (ValidationException $e) {
            // Re-throw to show validation errors on the form
            throw $e;
        } catch (\Exception $e) {
            Log::error('Error saving service: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            $this->dispatch('showToast', message: __('admin.error_occurred', ['error' => $e->getMessage()]), type: 'error');
        }
    }

    public function toggleStatus($serviceId)
    {
        $this->authorize('service.edit');

        try {
            $service = Service::findOrFail($serviceId);
            $service->update(['is_active' => !$service->is_active]);

            $status = $service->is_active ? 'activated' : 'deactivated';
            $this->dispatch('showToast', message: __('admin.service_status_changed', ['status' => $status]), type: 'success');
        } catch (\Exception $e) {
            Log::error('Error toggling service status: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            $this->dispatch('showToast', message: __('admin.error_status_change', ['error' => $e->getMessage()]), type: 'error');
        }
    }

    // Changed #[On('confirm-delete')] to #[On('deleteConfirmed')] to match the dispatch from showConfirmation
    #[On('deleteConfirmed')] // Listen for the event dispatched by the confirmation modal
    public function delete($id)
    {
        $this->authorize('service.delete');

        try {
            $service = Service::findOrFail($id);

            // Check if service has associated data
            if ($service->users()->count() > 0) {
                $this->dispatch('showToast', message: __('admin.cannot_delete_service_with_users'), type: 'error');
                return;
            }

            if ($service->categories()->count() > 0 || $service->keywords()->count() > 0 || $service->competitors()->count() > 0) {
                $this->dispatch('showToast', message: __('admin.cannot_delete_service_with_data'), type: 'error');
                return;
            }

            $service->delete();
            $this->dispatch('showToast', message: __('admin.service_deleted_success'), type: 'success');
            $this->resetPage(); // Refresh pagination after deletion
        } catch (\Exception $e) {
            Log::error('Error deleting service: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            $this->dispatch('showToast', message: __('admin.error_deletion', ['error' => $e->getMessage()]), type: 'error');
        }
    }

    public function getServicesProperty()
    {
        return Service::with(['manager', 'users'])
            ->withCount(['users', 'categories', 'keywords', 'competitors'])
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
            ->when($this->managerFilter, function ($query) {
                $query->where('manager_id', $this->managerFilter);
            })
            ->orderBy($this->sortBy, $this->sortDirection)
            ->paginate($this->perPage);
    }

    public function getManagersProperty()
    {
        return User::whereHas('roles', function ($query) {
            $query->whereIn('name', ['Super Admin', 'Admin', 'Manager']);
        })->orderBy('name')->get();
    }

    public function getStatsProperty()
    {
        $totalServices = Service::count();
        $activeServices = Service::where('is_active', true)->count();
        $inactiveServices = Service::where('is_active', false)->count();
        $servicesWithManagers = Service::whereNotNull('manager_id')->count();

        return [
            'total_services' => $totalServices,
            'active_services' => $activeServices,
            'inactive_services' => $inactiveServices,
            'services_with_managers' => $servicesWithManagers,
        ];
    }

    #[Layout('components.layouts.app')]
    #[Title('Manage Services')]
    public function render()
    {
        $breadcrumbs = [
            ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard')],
            ['label' => __('app.breadcrumb.administration'), 'url' => route('admin.services.management')],
            ['label' => __('app.breadcrumb.services')],
        ];

        return view('livewire.admin.services.index', [
            'services' => $this->services,
            'managers' => $this->managers,
            'stats' => $this->stats,
        ])->layout('components.layouts.app',[
            'breadcrumbs' => $breadcrumbs,
        ]);
    }
}
