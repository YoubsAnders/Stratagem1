<div class="modal fade" id="shareReportModal" tabindex="-1" aria-labelledby="shareReportModalLabel" aria-hidden="true" wire:ignore.self>
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="shareReportModalLabel">{{ __('reports.share_report') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('admin.close') }}"></button>
            </div>
            <div class="modal-body pt-0">
                <form wire:submit.prevent="share">
                    <div class="mb-3">
                        <label class="form-label">{{ __('reports.report') }}</label>
                        <input type="text" class="form-control" value="{{ $report->title ?? '' }}" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">{{ __('reports.recipient_email') }}</label>
                        <input type="email" class="form-control" wire:model="email" placeholder="{{ __('reports.email_placeholder') }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">{{ __('reports.message_optional') }}</label>
                        <textarea class="form-control" wire:model="message" rows="3" placeholder="{{ __('reports.message_placeholder') }}"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">{{ __('reports.permission_level') }}</label>
                        <select class="form-select" wire:model="permission" required>
                            <option value="view">{{ __('reports.can_view_only') }}</option>
                            <option value="download">{{ __('reports.can_view_download') }}</option>
                        </select>
                    </div>

                    <div class="modal-footer border-0 pt-3">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('admin.cancel') }}</button>
                        <button type="submit" class="btn btn-primary">
                            <span wire:loading wire:target="share" class="spinner-border spinner-border-sm me-1"></span>
                            {{ __('reports.share_report') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('livewire:initialized', () => {
        const modal = new bootstrap.Modal(document.getElementById('shareReportModal'));

        Livewire.on('openModal', ($modalComponent) => {
            if ($modalComponent.component === 'admin.reports.share-report') {
                modal.show();
            }
        });

        Livewire.on('close-modal', ($modalComponent) => {
            if ($modalComponent.component === 'admin.reports.share-report') {
                modal.hide();
            }
        });

        Livewire.on('report-shared', () => {
            modal.hide();
            Toast.fire({
                icon: 'success',
                title: '{{ __('reports.report_shared_successfully') }}'
            });
        });
    });
</script>
@endpush