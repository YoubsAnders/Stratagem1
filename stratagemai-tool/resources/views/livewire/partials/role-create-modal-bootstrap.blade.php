@if($showCreateModal)
    <div class="modal-backdrop-right" wire:click="closeModals"></div>
    <div class="modal-right-slide show">
        <div class="modal-header">
            <div>
                <h5 class="modal-title" id="createRoleModalLabel">
                    <i class="fas fa-plus-circle me-2"></i>{{ __('admin.create_new_role') }}
                </h5>
                <p class="modal-subtitle mb-0">{{ __('admin.add_new_role_assign_permissions') }}</p>
            </div>
            <button type="button" class="btn-close" wire:click="closeModals" aria-label="{{ __('app.close') }}"></button>
        </div>
                
                <div class="modal-body">
                    <form wire:submit.prevent="createRole">
                        <div class="mb-3">
                            <label for="roleName" class="form-label fw-bold">{{ __('admin.role_name') }}</label>
                            <input type="text" 
                                wire:model="roleName" 
                                id="roleName"
                                class="form-control @error('roleName') is-invalid @enderror"
                                placeholder="{{ __('admin.enter_role_name') }}"
                            >
                            @error('roleName')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">{{ __('admin.permissions') }}</label>
                            <div class="border rounded p-3" style="max-height: 400px; overflow-y: auto;">
                                @foreach($permissions as $category => $categoryPermissions)
                                    <div class="mb-3">
                                        <h6 class="text-primary fw-bold mb-2">
                                            <i class="fas fa-folder me-1"></i>{{ ucfirst($category) }}
                                        </h6>
                                        <div class="row">
                                            @foreach($categoryPermissions as $permission)
                                                <div class="col-md-6 mb-2">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" 
                                                               wire:model="selectedPermissions" 
                                                               value="{{ $permission->name }}"
                                                               id="{{ $permission->name }}_create"
                                                        >
                                                        <label class="form-check-label" for="{{ $permission->name }}_create">
                                                            {{ str_replace($category . '.', '', $permission->name) }}
                                                        </label>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </form>
                </div>
                
                <div class="modal-footer">
                    <button type="button" wire:click="closeModals" class="btn btn-secondary">
                        <i class="fas fa-times me-1"></i>{{ __('app.cancel') }}
                    </button>
                    <button type="button" wire:click="createRole" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i>{{ __('admin.create_role') }}
                    </button>
                </div>
        </div>
    </div>
@endif
