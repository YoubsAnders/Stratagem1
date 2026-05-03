@if($showModal)
<div class="modal-backdrop-right" wire:click="closeModal"></div>
<div class="modal-right-slide show">
    <div class="modal-header">
        <div>
            <h5 class="modal-title">{{ $editMode ? __('admin.edit_category') : __('admin.add_new_category') }}</h5>
            <p class="modal-subtitle mb-0">{{ $editMode ? __('admin.update_category_details') : __('admin.create_new_category_entry') }}</p>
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
                <label for="categoryName" class="form-label">{{ __('admin.category_name') }} <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="categoryName" wire:model="name" placeholder="{{ __('admin.enter_category_name') }}">
                @error('name') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label for="categoryDescription" class="form-label">{{ __('admin.description') }}</label>
                <textarea class="form-control" id="categoryDescription" wire:model="description" rows="3" placeholder="{{ __('admin.enter_category_description') }}"></textarea>
                @error('description') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="form-group mb-4">
                        <label for="categoryColor" class="form-label">{{ __('admin.color') }} <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="color" class="form-control form-control-color" id="categoryColor" wire:model="color">
                            <input type="text" class="form-control form-control-sm" wire:model="color" placeholder="#3b82f6">
                        </div>
                        @error('color') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group mb-4">
                        <label for="categoryIcon" class="form-label">{{ __('admin.icon') }} <span class="text-danger">*</span></label>
                        <div class="d-flex gap-2 align-items-center">
                            <select class="form-select" id="categoryIcon" wire:model.defer="icon">
                                <option value="bi-tag">{{ __('admin.tag') }}</option>
                                <option value="bi-folder">{{ __('admin.folder') }}</option>
                                <option value="bi-collection">{{ __('admin.collection') }}</option>
                                <option value="bi-bookmark">{{ __('admin.bookmark') }}</option>
                                <option value="bi-star">{{ __('admin.star') }}</option>
                                <option value="bi-heart">{{ __('admin.heart') }}</option>
                                <option value="bi-flag">{{ __('admin.flag') }}</option>
                                <option value="bi-gear">{{ __('admin.gear') }}</option>
                                <option value="bi-globe">{{ __('admin.globe') }}</option>
                                <option value="bi-building">{{ __('admin.building') }}</option>
                            </select>
                        </div>
                        @error('icon') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="form-group mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="categoryActive" wire:model.defer="is_active">
                    <label class="form-check-label" for="categoryActive">
                        {{ __('admin.active') }}
                    </label>
                </div>
            </div>
        </form>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-light mx-3" wire:click="closeModal">{{ __('admin.cancel') }}</button>
        <button type="button" class="btn btn-primary px-4" wire:click="save">
            {{ $editMode ? __('admin.update') : __('admin.create') }}
        </button>
    </div>
</div>
@endif