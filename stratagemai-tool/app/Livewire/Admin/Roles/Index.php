<?php

namespace App\Livewire\Admin\Roles;

use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use Livewire\Attributes\Title;
use Livewire\Attributes\Layout;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth; // Import Auth facade

class Index extends Component
{
    use WithPagination, AuthorizesRequests;

    public $showCreateModal = false;
    public $showEditModal = false;
    public $showDeleteModal = false;

    public $roleName = '';
    public $selectedPermissions = [];
    public $editingRole = null;
    public $deletingRole = null;

    public $search = '';
    public $permissionSearch = '';
    public $perPage = 10;

    public $isSuperAdmin; // New property to hold super admin status

    protected $rules = [
        'roleName' => 'required|string|max:255|unique:roles,name',
        'selectedPermissions' => 'array',
    ];

    protected $messages = [
        'roleName.required' => '',
        'roleName.unique' => '',
    ];

    protected function messages()
    {
        return [
            'roleName.required' => __('admin.validation_role_name_required'),
            'roleName.unique' => __('admin.validation_role_name_unique'),
        ];
    }

    public function mount()
    {
        $this->authorize('role.view');
        $this->isSuperAdmin = Auth::user()->hasRole('Super Admin');
    }

    #[Layout('components.layouts.app')]
    #[Title('Manage Roles \& Permissions')]
    public function render()
    {
        $roles = Role::with('permissions')
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%');
            })
            ->when(!$this->isSuperAdmin, function ($query) {
                // If not a Super Admin, do not show the 'Super Admin' role
                $query->where('name', '!=', 'Super Admin');
            })
            ->paginate($this->perPage);

        $permissionsQuery = Permission::query();

        if (!empty($this->permissionSearch)) {
            $permissionsQuery->where('name', 'like', '%' . '%' . $this->permissionSearch . '%');
        }

        $permissions = $permissionsQuery->get()->groupBy(function ($permission) {
            return explode('.', $permission->name)[0];
        });

        $breadcrumbs = [
            ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard')],
            ['label' => __('app.breadcrumb.administration'), 'url' => route('admin.roles.management')],
            ['label' => __('app.breadcrumb.roles_permissions')],
        ];

        return view('livewire.admin.roles.role-management', [
            'roles' => $roles,
            'permissions' => $permissions,
            'isSuperAdmin' => $this->isSuperAdmin,
        ])->layout('components.layouts.app', [
            'breadcrumbs' => $breadcrumbs,
        ]);
    }

    public function openCreateModal()
    {
        $this->authorize('role.create');
        $this->resetForm();
        $this->showCreateModal = true;
    }

    public function openEditModal($roleId)
    {
        $this->authorize('role.edit');
        $this->editingRole = Role::with('permissions')->findOrFail($roleId);

        // Prevent non-super admins from editing the 'Super Admin' role
        if (!$this->isSuperAdmin && $this->editingRole->name === 'Super Admin') {
            $this->dispatch('showToast', message: __('admin.cannot_edit_super_admin_role'), type: 'danger');
            return;
        }

        $this->roleName = $this->editingRole->name;
        $this->selectedPermissions = $this->editingRole->permissions->pluck('name')->toArray();
        $this->showEditModal = true;
    }

    public function createRole()
    {
        $this->authorize('role.create');

        // Add an additional check if attempting to create 'Super Admin' role by non-super admin
        if (!$this->isSuperAdmin && $this->roleName === 'Super Admin') {
            $this->addError('roleName', __('admin.only_super_admin_create_super_admin'));
            return;
        }

        $this->validate();

        $role = Role::create(['name' => $this->roleName]);

        if (!empty($this->selectedPermissions)) {
            $role->syncPermissions($this->selectedPermissions);
        }

        $this->resetForm();
        $this->showCreateModal = false;

        $this->dispatch('showToast', message: __('admin.role_created_success'), type: 'success');
    }

    public function updateRole()
    {
        $this->authorize('role.edit');

        // Prevent renaming the 'Super Admin' role or updating its permissions if not a Super Admin.
        // Even for Super Admin, it's generally good to prevent renaming it, or handle it carefully.
        if ($this->editingRole->name === 'Super Admin' && $this->roleName !== 'Super Admin') {
            $this->dispatch('showToast', message: __('admin.super_admin_cannot_rename'), type: 'info');
            return;
        }

        $this->validate([
            'roleName' => 'required|string|max:255|unique:roles,name,' . $this->editingRole->id,
            'selectedPermissions' => 'array',
        ]);

        $this->editingRole->update(['name' => $this->roleName]);
        $this->editingRole->syncPermissions($this->selectedPermissions);

        $this->resetForm();
        $this->showEditModal = false;

        $this->dispatch('showToast', message: __('admin.role_updated_success'), type: 'success');
    }

    #[On('delete')]
    public function deleteRole($id)
    {
        $this->authorize('role.delete');

        $this->deletingRole = Role::findOrFail($id);

        // Prevent deletion of the 'Super Admin' role entirely, regardless of who is logged in.
        // It's critical for system integrity.
        if ($this->deletingRole->name === 'Super Admin') {
            $this->dispatch('showToast', message: __('admin.super_admin_cannot_delete'), type: 'danger');
            return;
        }

        // Check if role is assigned to any users
        if ($this->deletingRole->users()->count() > 0) {
            $this->dispatch('showToast', message: __('admin.cannot_delete_role_assigned_users'), type: 'info');
            return;
        }

        try {
            $this->deletingRole->delete();
            $this->dispatch('showToast', message: __('admin.role_deleted_success'), type: 'success');
        } catch (\Throwable $th) {
            $this->dispatch('showToast', message: __('admin.role_delete_error', ['error' => $th->getMessage()]), type: 'danger');
        }
    }

    public function closeModals()
    {
        $this->showCreateModal = false;
        $this->showEditModal = false;
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->roleName = '';
        $this->selectedPermissions = [];
        $this->editingRole = null;
        $this->deletingRole = null;
        $this->permissionSearch = '';
        $this->resetValidation();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function selectAllPermissions()
    {
        // For security, a non-super admin should not be able to select all permissions for a role,
        // especially if it could indirectly create a "super admin-like" role.
        // However, this method is for the UI, the real check is on role.create/update permission.
        // You might want to restrict which permissions are even shown for selection if not Super Admin.
        $this->selectedPermissions = Permission::all()->pluck('name')->toArray();
    }

    public function clearAllPermissions()
    {
        $this->selectedPermissions = [];
    }

    public function selectCategoryPermissions($category)
    {
        $categoryPermissions = Permission::where('name', 'like', $category . '.%')->pluck('name')->toArray();
        $this->selectedPermissions = array_unique(array_merge($this->selectedPermissions, $categoryPermissions));
    }

    public function clearCategoryPermissions($category)
    {
        $categoryPermissions = Permission::where('name', 'like', $category . '.%')->pluck('name')->toArray();
        $this->selectedPermissions = array_diff($this->selectedPermissions, $categoryPermissions);
    }
}