{{-- Single User Create/Edit Modal --}}
@if($showModal)
<div class="modal-backdrop-right" wire:click="closeModal"></div>
<div class="modal-right-slide show" style="max-width: 800px; width: 100%;">
    <div class="modal-header">
        <div>
            <h5 class="modal-title">{{ $editMode ? __('admin.edit_user') : __('admin.create_new_user') }}</h5>
            <p class="modal-subtitle mb-0">{{ $editMode ? __('admin.update_user_information') : __('admin.add_new_user_system') }}</p>
        </div>
        <button type="button" class="btn-close" wire:click="closeModal">
            <svg xmlns="http://www.w3.org/2000/svg" class="text-white" width="34" height="34" fill="currentColor" viewBox="0 0 34 34" aria-hidden="true" focusable="false">
                <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z" />
            </svg>
        </button>
    </div>
    <div class="modal-body pb-5 mb-5">
        <form wire:submit.prevent="{{ $editMode ? 'updateUser' : 'createUser' }}">
            <div class="form-group row mb-3">
                <div class='col-12 col-md-6 col-lg-6'>
                    <label for="userName" class="form-label fw-bold">{{ __('admin.user_name') }}</label>
                    <input type="text"
                        wire:model="userName"
                        id="userName"
                        class="form-control @error('userName') is-invalid @enderror"
                        placeholder="{{ __('admin.enter_user_name') }}">
                    @error('userName')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class='col-12 col-md-6 col-lg-6'>
                    <label for="userEmail" class="form-label fw-bold">{{ __('admin.user_email') }}</label>
                    <input type="email"
                        wire:model="userEmail"
                        id="userEmail"
                        class="form-control @error('userEmail') is-invalid @enderror"
                        placeholder="{{ __('admin.enter_user_email') }}">
                    @error('userEmail')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

            </div>

            <div class="form-group row mb-3">
                <div class='col-12 col-md-6 col-lg-6'>
                    <label for="userPassword" class="form-label fw-bold">{{ __('app.password') }}</label>
                    <input type="password"
                        wire:model="userPassword"
                        id="userPassword"
                        class="form-control @error('userPassword') is-invalid @enderror"
                        placeholder="{{ $editMode ? __('admin.leave_blank_keep_password') : __('admin.password_placeholder') }}">
                    @error('userPassword')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class='col-12 col-md-6 col-lg-6'>
                    <label for="userPasswordConfirmation" class="form-label fw-bold">{{ __('admin.confirm_password') }}</label>
                    <input type="password"
                        wire:model="userPasswordConfirmation"
                        id="userPasswordConfirmation"
                        class="form-control @error('userPasswordConfirmation') is-invalid @enderror"
                        placeholder="{{ $editMode ? __('admin.leave_blank_keep_password') : __('admin.confirm_password_placeholder') }}">
                    @error('userPasswordConfirmation')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

            </div>

            <div class="mb-3">
                <label for="selectedService" class="form-label fw-bold">{{ __('app.service') }}</label>
                <select wire:model="selectedService" id="selectedService" class="form-select @error('selectedService') is-invalid @enderror">
                    <option value="">{{ __('app.none') }}</option>
                    @foreach($services as $service)
                    <option value="{{ $service->id }}">{{ $service->name }}</option>
                    @endforeach
                </select>
                @error('selectedService')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">{{ __('admin.roles') }}</label>
                <div class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                    @foreach($roles as $role)
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox"
                            wire:click="toggleRole('{{ $role->id }}')"
                            value="{{ $role->id }}"
                            id="role_{{ str_replace('-', '_', $role->id) }}"
                            {{ in_array($role->id, $selectedRoles) ? 'checked' : '' }}>
                        <label class="form-check-label" for="role_{{ str_replace('-', '_', $role->id) }}">
                            {{ $role->name }}
                        </label>
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="form-check form-switch mb-4">
                <input class="form-check-input" type="checkbox" wire:model="isActive" id="isActive" {{ $isActive ? 'checked' : '' }}>
                <label class="form-check-label" for="isActive">{{ __('app.active') }}</label>
            </div>

            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">{{ __('admin.alert_preferences') }}</h6>
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" wire:model.live="is_subscribed_to_alerts" id="is_subscribed_to_alerts" {{ $is_subscribed_to_alerts ? 'checked' : '' }}>
                <label class="form-check-label" for="is_subscribed_to_alerts">
                    {{ __('admin.receive_alerts') }}
                </label>
            </div>

            @if($is_subscribed_to_alerts)
            <div class="form-group row mb-3">
                <div class='col-12 col-md-6 col-lg-6'>
                    <x-choices-multi-select
                        id="alert_channels"
                        wire-model="alert_channels"
                        label="{{ __('admin.preferred_alert_channels') }}"
                        :options="$alertChannelOptions"
                        :selected="$alert_channels"
                        help="{{ __('admin.select_alert_channels_help') }}"
                        :error="$errors->first('alert_channels')" />

                </div>

                <div class='col-12 col-md-6 col-lg-6'>
                    <x-choices-multi-select
                        id="selected_alert_conditions"
                        wire-model="selectedAlertConditions"
                        label="{{ __('admin.subscribe_to_alert_conditions') }}"
                        :options="$availableAlertConditions"
                        :selected="$selectedAlertConditions"
                        help="{{ __('admin.select_alert_conditions_help') }}"
                        :error="$errors->first('selectedAlertConditions')" />
                </div>
            </div>
            @endif
        </form>
    </div>
    <div class="modal-footer my-3">
        <button type="button" wire:click="closeModal" class="btn btn-light mx-3">
            {{ __('app.cancel') }}
        </button>
        <button type="button" wire:click="{{ $editMode ? 'updateUser' : 'createUser' }}" class="btn btn-primary">
           {{ $editMode ? __('admin.update_user') : __('admin.create_user') }}
        </button>
    </div>
</div>
@endif