{{-- Export Button --}}
@can('captured_data.export')
<button class="btn btn-outline-primary" wire:click="$set('showExportModal', true)">
    <svg class="w-4 h-4 me-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
    </svg>
    {{ __('admin.export') }}
</button>
@endcan

{{-- Export Modal --}}
@if($showExportModal)
{{-- Backdrop to cover screen and close modal on click --}}
<div class="modal-backdrop-right" wire:click="$set('showExportModal', false)"></div>

{{-- Sliding panel from right --}}
<div class="modal-right-slide show">
    <div class="modal-header">
        <div>
            <h5 class="modal-title">{{ __('admin.select_export_format') }}</h5>
            {{-- Optional subtitle if needed --}}
            {{-- <p class="modal-subtitle mb-0">Choose the format for export</p> --}}
        </div>
        <button type="button" class="btn-close" wire:click="$set('showExportModal', false)">
            <svg xmlns="http://www.w3.org/2000/svg" class="text-white" width="34" height="34" fill="currentColor" viewBox="0 0 34 34" aria-hidden="true" focusable="false">
                <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z" />
            </svg>
        </button>
    </div>

    <div class="modal-body">
        @foreach(['xlsx' => __('admin.excel_xlsx'), 'csv' => __('admin.csv'), 'pdf' => __('admin.pdf')] as $format => $label)
        <div class="form-check mb-2">
            <input
                class="form-check-input"
                type="radio"
                id="export_{{ $format }}"
                wire:model="exportFormat"
                value="{{ $format }}">
            <label class="form-check-label" for="export_{{ $format }}">{{ $label }}</label>
        </div>
        @endforeach
    </div>

    <div class="modal-footer">
        <button type="button" class="btn btn-light mx-3" wire:click="$set('showExportModal', false)">{{ __('admin.cancel') }}</button>
        <button type="button" class="btn btn-primary px-4" wire:click="export">{{ __('admin.download') }}</button>
    </div>
</div>
@endif


{{-- Modal backdrop --}}
@if($showExportModal)
<div class="modal-backdrop fade show"></div>
@endif