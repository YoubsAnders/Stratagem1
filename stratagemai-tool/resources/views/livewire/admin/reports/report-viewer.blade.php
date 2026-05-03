<div class="modal fade" id="reportViewerModal" tabindex="-1" aria-labelledby="reportViewerModalLabel" aria-hidden="true" wire:ignore.self>
    <div class="modal-dialog modal-xl">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="reportViewerModalLabel">
                    @if($report)
                    {{ __('reports.report') }}: {{ $report->title }}
                    @else
                    {{ __('reports.report_viewer') }}
                    @endif
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('admin.close') }}"></button>
            </div>
            <div class="modal-body pt-0">
                @if($isLoading)
                <div class="d-flex justify-content-center align-items-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">{{ __('reports.loading') }}...</span>
                    </div>
                    <span class="ms-3">{{ __('reports.loading_report') }}...</span>
                </div>
                @elseif($error)
                <div class="alert alert-danger">
                    <div class="d-flex align-items-center">
                        <svg class="bi flex-shrink-0 me-2" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z" />
                        </svg>
                        <div>
                            <h5 class="alert-heading">{{ __('reports.error_loading_report') }}</h5>
                            <p class="mb-0">{{ $error }}</p>
                        </div>
                    </div>
                </div>
                @elseif($report)
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="text-muted small">
                        {{ __('reports.generated') }}: {{ $report->created_at->format('M j, Y g:i A') }}
                        @if($report->period_start && $report->period_end)
                        | {{ __('reports.period') }}: {{ $report->period_start->format('M j, Y') }} - {{ $report->period_end->format('M j, Y') }}
                        @endif
                    </div>
                    <div>
                        <button class="btn btn-sm btn-outline-primary" wire:click="downloadReport">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            {{ __('reports.download') }}
                        </button>
                    </div>
                </div>

                <div class="report-container bg-white p-3 rounded border">
                    @if($report->format === 'pdf')
                    <iframe src="{{ $content }}" width="100%" height="600" style="border: none;"></iframe>
                    @elseif($report->format === 'json')
                    <pre class="p-3 bg-light rounded">{{ json_encode(json_decode($content), JSON_PRETTY_PRINT) }}</pre>
                    @elseif(in_array($report->format, ['csv', 'excel']))
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm">
                            <thead class="table-light">
                                <tr>
                                    @foreach($content[0] ?? [] as $key => $value)
                                    <th>{{ is_string($key) ? ucwords(str_replace('_', ' ', $key)) : 'Column ' . ($key + 1) }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($content as $index => $row)
                                @if($index > 0) {{-- Skip header row --}}
                                <tr>
                                    @foreach($row as $value)
                                    <td>{{ is_array($value) ? json_encode($value) : $value }}</td>
                                    @endforeach
                                </tr>
                                @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="alert alert-info">
                        {{ __('reports.format_cannot_preview') }}
                    </div>
                    @endif
                </div>
                @else
                <div class="alert alert-warning">
                    {{ __('reports.no_report_data') }}
                </div>
                @endif
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('admin.close') }}</button>
            </div>
        </div>
    </div>
</div>