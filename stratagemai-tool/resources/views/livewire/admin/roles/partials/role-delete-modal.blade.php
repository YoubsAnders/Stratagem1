@if($showDeleteModal)
    <div class="modal-backdrop-right" wire:click="closeModals"></div>
    <div class="modal-right-slide show">
        <div class="modal-header">
            <div>
                <h5 class="modal-title" id="deleteRoleModalLabel">
                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>{{ __('admin.delete_role') }}
                </h5>
                <p class="modal-subtitle mb-0">{{ __('admin.action_cannot_be_undone') }}</p>
            </div>
            <button type="button" class="btn-close" wire:click="closeModals" aria-label="{{ __('admin.close') }}"></button>
        </div>
                
                <div class="modal-body">
                    <div class="text-center">
                        <i class="fas fa-trash-alt fa-3x text-danger mb-3"></i>
                        <h6 class="mb-3">{{ __('admin.are_you_sure_delete_role') }}</h6>
                        @if($deletingRole)
                            <p class="mb-3">
                                {{ __('admin.role') }}: <strong class="text-danger">{{ $deletingRole->name }}</strong>
                            </p>
                            <div class="alert alert-warning">
                                <i class="fas fa-info-circle me-1"></i>
                                {{ __('admin.delete_role_warning') }}
                            </div>
                        @endif
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" wire:click="closeModals" class="btn btn-secondary">
                        <i class="fas fa-times me-1"></i>{{ __('app.cancel') }}
                    </button>
                    <button type="button" wire:click="deleteRole" class="btn btn-danger">
                        <i class="fas fa-trash me-1"></i>{{ __('admin.delete_role') }}
                    </button>
                </div>
                
            </div>
        </div>
    </div>
@endif
