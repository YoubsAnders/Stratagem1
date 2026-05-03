@if($showPasswordModal)
<div class="modal-backdrop-right" wire:click="closeModals"></div>
<div class="modal-right-slide show">
    <div class="modal-header">
        <div>
            <h5 class="modal-title" id="passwordModalLabel">
                <i class="fas fa-key me-2"></i>{{ __('admin.change_password') }}
            </h5>
            <p class="modal-subtitle mb-0">{{ __('admin.update_user_password') }}</p>
        </div>
        <button type="button" class="btn-close" wire:click="closeModal">
            <svg xmlns="http://www.w3.org/2000/svg" class="text-white" width="34" height="34" fill="currentColor" viewBox="0 0 34 34" aria-hidden="true" focusable="false">
                <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z" />
            </svg>
        </button>
    </div>

    <div class="modal-body">
        @if($passwordUser)
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>
            {{ __('admin.changing_password_for') }}: <strong>{{ $passwordUser->name }}</strong>
        </div>
        @endif

        <form wire:submit.prevent="updatePassword">
            <div class="mb-3">
                <label for="passwordUserPassword" class="form-label fw-bold">{{ __('admin.new_password') }}</label>
                <input type="password"
                    wire:model="userPassword"
                    id="passwordUserPassword"
                    class="form-control @error('userPassword') is-invalid @enderror"
                    placeholder="{{ __('admin.enter_new_password') }}">
                @error('userPassword')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="passwordUserPasswordConfirmation" class="form-label fw-bold">{{ __('admin.confirm_new_password') }}</label>
                <input type="password"
                    wire:model="userPasswordConfirmation"
                    id="passwordUserPasswordConfirmation"
                    class="form-control @error('userPasswordConfirmation') is-invalid @enderror"
                    placeholder="{{ __('admin.confirm_new_password_placeholder') }}">
                @error('userPasswordConfirmation')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>{{ __('app.note') }}:</strong> {{ __('admin.user_next_login_new_password') }}
            </div>
        </form>
    </div>

    <div class="modal-footer py-2">
        <button type="button" wire:click="closeModals" class="btn btn-light mx-3">
            {{ __('app.cancel') }}
        </button>
        <button type="button" wire:click="updatePassword" class="btn btn-primary">
            {{ __('admin.change_password') }}
        </button>
    </div>
</div>
@endif