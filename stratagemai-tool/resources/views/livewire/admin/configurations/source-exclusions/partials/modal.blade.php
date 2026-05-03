@if($showModal)
<div class="modal-backdrop-right" wire:click="closeModal"></div>
<div class="modal-right-slide show">
    <div class="modal-header">
        <div>
            <h5 class="modal-title">{{ $editMode ? __('admin.edit_source_exclusion') : __('admin.add_new_source_exclusion') }}</h5>
            <p class="modal-subtitle mb-0">{{ $editMode ? __('admin.update_source_exclusion_details') : __('admin.create_new_source_exclusion_entry') }}</p>
        </div>
        <button type="button" class="btn-close" wire:click="closeModal">
            <svg xmlns="http://www.w3.org/2000/svg" class="text-white" width="34" height="34" fill="currentColor" viewBox="0 0 34 34" aria-hidden="true" focusable="false">
                <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z" />
            </svg>
        </button>
    </div>
    <div class="modal-body">
        <form wire:submit.prevent="save">
            <div class="form-group mb-4">
                <label for="exclusionName" class="form-label">{{ __('admin.exclusion_name') }}</label>
                <input type="text" class="form-control" id="exclusionName" wire:model.defer="exclusionName" placeholder="{{ __('admin.enter_exclusion_name') }}">
                @error('exclusionName') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label for="exclusionType" class="form-label">{{ __('admin.exclusion_type') }}</label>
                <select class="form-select" id="exclusionType" wire:model.defer="exclusionType">
                    <option value="">{{ __('admin.select_exclusion_type') }}</option>
                    @foreach ($exclusionTypes as $type)
                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                    @endforeach
                </select>
                @error('exclusionType') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label for="exclusionPattern" class="form-label">{{ __('admin.pattern_url') }}</label>
                <input type="text" class="form-control" id="exclusionPattern" wire:model.defer="exclusionPattern" placeholder="{{ __('admin.enter_pattern_url_exclude') }}">
                <div class="form-text">{{ __('admin.exclusion_pattern_examples') }}</div>
                @error('exclusionPattern') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label for="exclusionReason" class="form-label">{{ __('admin.description_reason') }}</label>
                <textarea class="form-control" id="exclusionReason" wire:model.defer="exclusionReason" rows="3" placeholder="{{ __('admin.enter_reason_description') }}"></textarea>
                @error('exclusionReason') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="exclusionActive" wire:model.defer="exclusionActive">
                    <label class="form-check-label" for="exclusionActive">
                        {{ __('app.active') }}
                    </label>
                </div>
            </div>
        </form>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-light mx-3" wire:click="closeModal">{{ __('app.cancel') }}</button>
        <button type="button" class="btn btn-primary px-4" wire:click="save">
            {{ $editMode ? __('app.update') : __('app.create') }}
        </button>
    </div>
</div>
@endif