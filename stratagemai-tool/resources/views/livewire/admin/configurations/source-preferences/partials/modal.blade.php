<div class="modal-backdrop-right" wire:click="closeModal"></div>
<div class="modal-right-slide show">
    <div class="modal-header">
        <div>
            <h5 class="modal-title">{{ $editMode ? 'Edit Source Preference' : 'Add New Source Preference' }}</h5>
            <p class="modal-subtitle mb-0">{{ $editMode ? 'Update source preference details' : 'Create a new source preference entry' }}</p>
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
                <label for="source_name" class="form-label">Source Name</label>
                <input type="text" class="form-control" id="source_name" wire:model="source_name" placeholder="Enter source name">
                @error('source_name') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label for="source_url" class="form-label">Source URL</label>
                <input type="text" class="form-control" id="source_url" wire:model="source_url" placeholder="Enter source URL">
                @error('source_url') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label for="source_category_id" class="form-label">Category</label>
                <select class="form-select" id="source_category_id" wire:model="source_category_id">
                    <option value="">Select a category</option>
                    @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('source_category_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <label for="source_description" class="form-label">Description/Reason</label>
                <textarea class="form-control" id="source_description" wire:model="source_description" rows="3" placeholder="Enter reason for exclusion or description"></textarea>
                @error('source_description') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="form-group mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="source_active" wire:model="source_active">
                    <label class="form-check-label" for="source_active">
                        Active
                    </label>
                </div>
            </div>
        </form>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-light mx-3" wire:click="closeModal">Cancel</button>
        <button type="button" class="btn btn-primary px-4" wire:click="save">
            {{ $editMode ? 'Update' : 'Create' }}
        </button>
    </div>
</div>