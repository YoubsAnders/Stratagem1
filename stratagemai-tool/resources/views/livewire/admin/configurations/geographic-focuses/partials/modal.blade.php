<!-- Right Sliding Modal -->
@if($showModal)
<div class="modal-backdrop-right" wire:click="closeModal"></div>
<div class="modal-right-slide show">
    <div class="modal-header">
        <div>
            <h5 class="modal-title">{{ $editMode ? __('admin.edit_geographic_focus') : __('admin.add_new_geographic_focus') }}</h5>
            <p class="modal-subtitle mb-0">{{ $editMode ? __('admin.update_focus_details') : __('admin.create_new_focus_entry') }}</p>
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
                <label for="code" class="form-label">{{ __('admin.code') }}</label>
                <input type="text" class="form-control" id="code" wire:model.defer="code" placeholder="{{ __('admin.enter_code') }}">
                @error('code') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label for="name" class="form-label">{{ __('app.name') }}</label>
                <input type="text" class="form-control" id="name" wire:model.defer="name" placeholder="{{ __('admin.enter_name') }}">
                @error('name') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label for="description" class="form-label">{{ __('app.description') }}</label>
                <textarea class="form-control" id="description" wire:model.defer="description" placeholder="{{ __('admin.enter_description_optional') }}"></textarea>
                @error('description') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label for="sort_order" class="form-label">{{ __('admin.sort_order') }}</label>
                <input type="number" class="form-control" id="sort_order" wire:model.defer="sort_order" placeholder="{{ __('admin.enter_sort_order') }}" min="0">
                @error('sort_order') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label class="form-label">{{ __('app.status') }}</label>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="is_active" wire:model.defer="is_active">
                    <label class="form-check-label" for="is_active">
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