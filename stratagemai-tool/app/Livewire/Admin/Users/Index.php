<?php

namespace App\Livewire\Admin\Users;

use App\Models\User;
use Livewire\Component;
use App\Models\Service;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use Livewire\Attributes\Title;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Log; // Import Log facade for error handling
use App\Models\AlertCondition; // Import AlertCondition model

class Index extends Component
{
    use WithPagination, AuthorizesRequests;

    // Modal control properties
    public $showModal = false; // Single modal for create/edit
    public $editMode = false; // True for edit, false for create
    public $showDeleteModal = false;
    public $showPasswordModal = false;

    // Form properties
    public $userName = '';
    public $userEmail = '';
    public $userPassword = '';
    public $userPasswordConfirmation = '';
    public $selectedRoles = [];
    public $selectedService = '';
    public $isActive = true;
    public $editingUser = null; // Stores the User model for editing
    public $deletingUser = null;
    public $passwordUser = null;

    // Properties for alert preferences
    public $alert_channels = [];
    public $is_subscribed_to_alerts = true; // Default to true for new users
    public $selectedAlertConditions = []; // Holds IDs of subscribed alert conditions

    // Filters and pagination
    public $search = '';
    public $serviceFilter = '';
    public $roleFilter = '';
    public $statusFilter = '';
    public $perPage = 10;

    /**
     * Options for alert channels, used in the multi-select component.
     */
    public function getAlertChannelOptionsProperty()
    {
        return [
            'email' => 'Email',
            'sms' => 'SMS',
            'slack' => 'Slack',
            'discord' => 'Discord',
            'webhook' => 'Webhook',
            'push' => 'Push Notification',
        ];
    }

    /**
     * Options for available alert conditions, used in the multi-select component.
     */
    public function getAvailableAlertConditionsProperty()
    {
        // Fetch all active alert conditions
        return AlertCondition::where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    protected function rules()
    {
        $rules = [
            'userName' => 'required|string|max:255',
            'userEmail' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->editingUser?->id),
            ],
            'selectedRoles' => 'array',
            'selectedService' => 'nullable|exists:services,id',
            'isActive' => 'boolean',
            // Validation rules for alert preferences fields
            'alert_channels' => 'nullable|array',
            'alert_channels.*' => 'in:email,sms,slack,discord,webhook,push',
            'is_subscribed_to_alerts' => 'boolean',
            'selectedAlertConditions' => 'nullable|array',
            'selectedAlertConditions.*' => 'exists:alert_conditions,id',
        ];

        // Password fields are always present now.
        // They are required for creation.
        // For editing, they are conditionally required if filled.
        if (!$this->editMode) {
            $rules['userPassword'] = 'required|string|min:8|confirmed';
            $rules['userPasswordConfirmation'] = 'required';
        } else {
            // In edit mode, if password fields are filled, validate them.
            // Otherwise, they are nullable.
            $rules['userPassword'] = 'nullable|string|min:8|confirmed';
            $rules['userPasswordConfirmation'] = 'nullable|required_with:userPassword'; // required_with ensures confirmation if password is given
        }

        return $rules;
    }

    protected function messages()
    {
        return [
            'userName.required' => __('admin.validation_user_name_required'),
            'userEmail.required' => __('admin.validation_email_required'),
            'userEmail.email' => __('admin.validation_email_format'),
            'userEmail.unique' => __('admin.validation_email_unique'),
            'userPassword.required' => __('admin.validation_password_required'),
            'userPassword.min' => __('admin.validation_password_min'),
            'userPassword.confirmed' => __('admin.validation_password_confirmed'),
            'alert_channels.*.in' => __('admin.invalid_alert_channels'),
            'selectedAlertConditions.*.exists' => __('admin.invalid_alert_conditions'),
            'userPasswordConfirmation.required_with' => __('admin.password_confirmation_required'),
        ];
    }

    public function mount()
    {
        $this->authorize('user.view');
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingServiceFilter()
    {
        $this->resetPage();
    }

    public function updatingRoleFilter()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    // Opens the modal for creating a new user
    public function openCreateModal()
    {
        $this->authorize('user.create');
        $this->resetForm(); // Reset all form fields to default for new user
        $this->editMode = false; // Set to create mode
        $this->showModal = true; // Show the single modal
    }

    // Opens the modal for editing an existing user
    public function openEditModal($userId)
    {
        $this->authorize('user.edit');
        $this->resetForm(); // Reset form first to clear previous state

        // Eager load roles, service, and alertConditions relationships
        $this->editingUser = User::with(['roles', 'service', 'alertConditions'])->findOrFail($userId);

        // Populate form fields with existing user data
        $this->userName = $this->editingUser->name;
        $this->userEmail = $this->editingUser->email;
        $this->selectedRoles = $this->editingUser->roles->pluck('id')->toArray();
        $this->selectedService = $this->editingUser->service_id;
        $this->isActive = $this->editingUser->is_active;
        $this->alert_channels = $this->editingUser->alert_channels ?? [];
        $this->is_subscribed_to_alerts = $this->editingUser->is_subscribed_to_alerts;
        $this->selectedAlertConditions = $this->editingUser->alertConditions->pluck('id')->toArray();

        $this->editMode = true; // Set to edit mode
        $this->showModal = true; // Show the single modal
    }

    public function openPasswordModal($userId)
    {
        $this->authorize('user.edit');
        $this->passwordUser = User::findOrFail($userId);
        $this->userPassword = '';
        $this->userPasswordConfirmation = '';
        $this->showPasswordModal = true;
    }

    // Consolidated close modal function for the main create/edit modal
    public function closeModal()
    {
        $this->showModal = false;
        $this->showDeleteModal = false; // Ensure other modals are also closed
        $this->showPasswordModal = false; // Ensure other modals are also closed
        $this->resetForm(); // Reset form state after closing
    }

    public function toggleRole($roleId)
    {
        if (in_array($roleId, $this->selectedRoles)) {
            // Remove role from selected roles
            $this->selectedRoles = array_diff($this->selectedRoles, [$roleId]);
        } else {
            // Add role to selected roles
            $this->selectedRoles[] = $roleId;
        }

        // Re-index the array to ensure proper indexing
        $this->selectedRoles = array_values($this->selectedRoles);
    }

    public function createUser()
    {
        $this->authorize('user.create');

        try {
            $this->validate();

            $user = User::create([
                'name' => $this->userName,
                'email' => $this->userEmail,
                'password' => Hash::make($this->userPassword),
                'service_id' => $this->selectedService ?: null,
                'is_active' => $this->isActive,
                'created_by' => auth()->id(),
                'alert_channels' => $this->alert_channels,
                'is_subscribed_to_alerts' => $this->is_subscribed_to_alerts,
            ]);

            if (!empty($this->selectedRoles)) {
                $user->syncRoles($this->selectedRoles);
            }

            $user->alertConditions()->sync($this->selectedAlertConditions);

            $this->resetForm();
            $this->showModal = false; // Close the single modal

            $this->dispatch('showToast', message: __('admin.user_created_success'), type: 'success');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Error creating user: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            $this->dispatch('showToast', message: __('admin.user_create_error'), type: 'error');
        }
    }

    public function updateUser()
    {
        $this->authorize('user.edit');

        try {
            // Validate all fields based on the dynamic rules()
            $this->validate();

            $this->editingUser->update([
                'name' => $this->userName,
                'email' => $this->userEmail,
                'service_id' => $this->selectedService ?: null,
                'is_active' => $this->isActive,
                'alert_channels' => $this->alert_channels,
                'is_subscribed_to_alerts' => $this->is_subscribed_to_alerts,
            ]);

            // Only update password if it's provided (i.e., not empty)
            if (!empty($this->userPassword)) {
                $this->editingUser->update([
                    'password' => Hash::make($this->userPassword),
                ]);
            }

            $this->editingUser->syncRoles($this->selectedRoles);
            $this->editingUser->alertConditions()->sync($this->selectedAlertConditions);

            $this->resetForm();
            $this->showModal = false; // Close the single modal

            $this->dispatch('showToast', message: __('admin.user_updated_success'), type: 'success');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Error updating user: ' . $e->getMessage(), ['user_id' => $this->editingUser->id, 'trace' => $e->getTraceAsString()]);
            $this->dispatch('showToast', message: __('admin.user_update_error') . $e, type: 'info');
        }
    }

    public function updatePassword()
    {
        $this->authorize('user.edit');

        try {
            $this->validate([
                'userPassword' => 'required|string|min:8|confirmed',
                'userPasswordConfirmation' => 'required',
            ]);

            $this->passwordUser->update([
                'password' => Hash::make($this->userPassword),
            ]);

            $this->resetPasswordForm();
            $this->showPasswordModal = false;

            $this->dispatch('showToast', message: __('admin.password_updated_success'), type: 'success');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Error updating password for user: ' . $e->getMessage(), ['user_id' => $this->passwordUser->id, 'trace' => $e->getTraceAsString()]);
            $this->dispatch('showToast', message: __('admin.password_update_error'), type: 'info');
        }
    }

    #[On('delete')]
    public function delete($id)
    {
        $this->authorize('user.delete');

        $this->deletingUser = User::findOrFail($id);

        if ($this->deletingUser->id === auth()->id()) {
            $this->dispatch('showToast', message: __('admin.cannot_delete_own_account'), type: 'info');
            return;
        }
        try {
            $this->deletingUser->alertConditions()->detach(); // Detach pivot records
            $this->deletingUser->delete();
            $this->dispatch('showToast', message: __('admin.user_deleted_success'), type: 'success');
        } catch (\Exception $e) {
            Log::error('Error deleting user: ' . $e->getMessage(), ['user_id' => $this->deletingUser->id, 'trace' => $e->getTraceAsString()]);
            $this->dispatch('showToast', message: __('admin.user_delete_error'), type: 'info');
        }
    }

    public function toggleUserStatus($userId)
    {
        $this->authorize('user.edit');

        $user = User::findOrFail($userId);

        if ($user->id === auth()->id() && $user->is_active) {
            $this->dispatch('showToast', message: __('admin.cannot_deactivate_own_account'), type: 'info');
            return;
        }

        try {
            $user->update(['is_active' => !$user->is_active]);

            $status = $user->is_active ? 'activated' : 'deactivated';
            $this->dispatch('showToast', message: __('admin.user_status_changed_success', ['status' => $status]), type: 'success');
        } catch (\Exception $e) {
            Log::error('Error toggling user status: ' . $e->getMessage(), ['user_id' => $user->id, 'trace' => $e->getTraceAsString()]);
            $this->dispatch('showToast', message: __('admin.user_status_change_error'), type: 'info');
        }
    }

    // Consolidated close modals function
    public function closeModals()
    {
        $this->showModal = false; // Close the main create/edit modal
        $this->showDeleteModal = false;
        $this->showPasswordModal = false;
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->userName = '';
        $this->userEmail = '';
        $this->userPassword = '';
        $this->userPasswordConfirmation = '';
        $this->selectedRoles = [];
        $this->selectedService = '';
        $this->isActive = true;
        $this->editingUser = null; // Important: Reset editingUser
        $this->deletingUser = null;
        $this->alert_channels = [];
        $this->is_subscribed_to_alerts = true;
        $this->selectedAlertConditions = [];

        $this->resetPasswordForm();
        $this->resetValidation(); // Reset all validation errors
    }

    private function resetPasswordForm()
    {
        $this->userPassword = '';
        $this->userPasswordConfirmation = '';
        $this->passwordUser = null;
        $this->resetValidation(['userPassword', 'userPasswordConfirmation']);
    }

    #[Layout('components.layouts.app')]
    #[Title('Manage Users')]
    public function render()
    {
        $users = User::with(['roles', 'service'])
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('email', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->serviceFilter, function ($query) {
                $query->where('service_id', $this->serviceFilter);
            })
            ->when($this->roleFilter, function ($query) {
                $query->whereHas('roles', function ($q) {
                    $q->where('id', $this->roleFilter);
                });
            })
            ->when($this->statusFilter !== '', function ($query) {
                $query->where('is_active', $this->statusFilter);
            })
            ->latest()
            ->paginate($this->perPage);

        $services = Service::active()->get();
        $roles = Role::all();

        $breadcrumbs = [
            ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard')],
            ['label' => __('app.breadcrumb.administration'), 'url' => route('admin.users.management')],
            ['label' => __('app.breadcrumb.users')],
        ];

        return view('livewire.admin.users.user-management', [
            'users' => $users,
            'services' => $services,
            'roles' => $roles,
            'alertChannelOptions' => $this->alertChannelOptions,
            'availableAlertConditions' => $this->availableAlertConditions,
        ])->layout('components.layouts.app', [
                    'breadcrumbs' => $breadcrumbs,
                ]);
    }

}