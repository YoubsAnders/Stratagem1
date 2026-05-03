@if($showEditModal)
<div class="modal-backdrop-right" wire:click="closeModals"></div>
<div class="modal-right-slide show">
    <div class="modal-header">
        <div>
            <h5 class="modal-title">{{ __('admin.edit_user') }}</h5>
            <p class="modal-subtitle mb-0">{{ __('admin.update_user_info_permissions') }}</p>
        </div>
        <button type="button" class="btn-close" wire:click="closeModal">
            <svg xmlns="http://www.w3.org/2000/svg" class="text-white" width="34" height="34" fill="currentColor" viewBox="0 0 34 34" aria-hidden="true" focusable="false">
                <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z" />
            </svg>
        </button>
    </div>
    <div class="modal-body">
        <form wire:submit.prevent="updateUser">
            <div class="mb-3">
                <label for="editUserName" class="form-label fw-bold">{{ __('app.user_name') }}</label>
                <input type="text"
                    wire:model="userName"
                    id="editUserName"
                    class="form-control @error('userName') is-invalid @enderror"
                    placeholder="{{ __('admin.enter_user_name') }}">
                @error('userName')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="editUserEmail" class="form-label fw-bold">{{ __('app.user_email') }}</label>
                <input type="email"
                    wire:model="userEmail"
                    id="editUserEmail"
                    class="form-control @error('userEmail') is-invalid @enderror"
                    placeholder="{{ __('admin.enter_user_email') }}">
                @error('userEmail')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="editSelectedDepartment" class="form-label fw-bold">{{ __('app.department') }}</label>
                <select wire:model="selectedDepartment" id="editSelectedDepartment" class="form-select">
                    <option value="">{{ __('app.none') }}</option>
                    @foreach($departments as $department)
                    <option value="{{ $department->id }}">{{ $department->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">{{ __('admin.roles') }}</label>
                <div class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                    @foreach($roles as $role)
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox"
                            wire:model="selectedRoles"
                            value="{{ $role->id }}"
                            id="edit_role_{{ $role->id }}">
                        <label class="form-check-label" for="edit_role_{{ $role->id }}">
                            {{ $role->name }}
                        </label>
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="form-check form-switch mb-4">
                <input class="form-check-input" type="checkbox" wire:model="isActive" id="editIsActive">
                <label class="form-check-label" for="editIsActive">{{ __('app.active') }}</label>
            </div>
        </form>
    </div>
    <div class="modal-footer my-2">
        <button type="button" wire:click="closeModals" class="btn btn-light mx-3">
            <i class="fas fa-times me-1"></i>{{ __('app.cancel') }}
        </button>
        <button type="button" wire:click="updateUser" class="btn btn-primary">
            <i class="fas fa-save me-1"></i>{{ __('admin.update_user') }}
        </button>
    </div>
</div>
@endif