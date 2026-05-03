<div>
    <div class="container-fluid p-4 py-3">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h4 mb-1 text-dark fw-semibold">{{ __('admin.ai_summarization_logs') }}</h1>
                <p class="text-muted mb-0">{{ __('admin.review_generated_summaries') }}</p>
            </div>
            {{-- Optional: Add a button to go back to captured data or perform other actions --}}

            <div class="d-flex gap-2">
                @can('captured_data.summarize')
                <button class="btn btn-outline-success d-flex align-items-center gap-2"
                    onclick="Livewire.dispatch('openSummarizer')"
                    title="{{ __('admin.generate_ai_analysis_title') }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path>
                    </svg>
                    {{ __('admin.ai_analyze') }}
                </button>
                @endcan
                <a href="{{ route('captured-data') }}" class="btn btn-outline-secondary d-flex align-items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Back to Captured Data
                </a>
            </div>

        </div>

        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <div class="bg-primary bg-opacity-10 p-2 rounded">
                                    <svg class="text-primary" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div>
                                <div class="text-muted small">{{ __('admin.total_summaries') }}</div>
                                <div class="h4 mb-0 fw-bold">{{ $totalSummaries }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <div class="bg-success bg-opacity-10 p-2 rounded">
                                    <svg class="text-success" width="20" height="20" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div>
                                <div class="text-muted small">{{ __('admin.total_cost_usd') }}</div>
                                <div class="h4 mb-0 fw-bold">${{ number_format($totalCost, 4) }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <div class="bg-danger bg-opacity-10 p-2 rounded">
                                    <svg class="text-danger" width="20" height="20" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-1 6h2v2h-2V7zm0 4h2v6h-2v-6z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div>
                                <div class="text-muted small">{{ __('admin.total_tokens') }}</div>
                                <div class="h4 mb-0 fw-bold">{{ number_format($totalTokens) }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <div class="bg-info bg-opacity-10 p-2 rounded">
                                    <svg class="text-info" width="20" height="20" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div>
                                <div class="text-muted small">{{ __('admin.avg_proc_time_s') }}</div>
                                <div class="h4 mb-0 fw-bold">{{ number_format($avgProcessingTime, 2) }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-md-6 col-lg-{{ $isSuperAdmin ? '3' : '4' }}">
                        <label class="form-label small text-muted fw-medium">{{ __('admin.search_summary_prompt') }}</label>
                        <div class="position-relative">
                            <svg class="position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                            <input type="text" class="form-control ps-5" placeholder="{{ __('alerts.search_summary_placeholder') }}"
                                wire:model.live.debounce.500ms="search">
                        </div>
                    </div>
                    @if($isSuperAdmin)
                    <div class="col-12 col-md-6 col-lg-2">
                        <label class="form-label small text-muted fw-medium">{{ __('admin.service') }}</label>
                        <select class="form-select" wire:model.live="serviceFilter">
                            <option value="">{{ __('admin.all_services') }}</option>
                            @foreach ($services as $service)
                            <option value="{{ $service->id }}">{{ $service->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    <div class="col-12 col-md-6 col-lg-3">
                        <label class="form-label small text-muted fw-medium">{{ __('admin.date_range') }}</label>
                        <select class="form-select" wire:model.live="dateRange">
                            <option value="1">{{ __('admin.last_24_hours') }}</option>
                            <option value="7">{{ __('admin.last_7_days') }}</option>
                            <option value="30">{{ __('admin.last_30_days') }}</option>
                            <option value="90">{{ __('admin.last_3_months') }}</option>
                            <option value="all">{{ __('admin.all_time') }}</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-lg-2">
                        <label class="form-label small text-muted fw-medium">{{ __('admin.entity_type') }}</label>
                        <select class="form-select" wire:model.live="filterEntityType">
                            <option value="">{{ __('admin.all_types') }}</option>
                            <option value="keyword">{{ __('admin.keyword') }}</option>
                            <option value="competitor">{{ __('admin.competitor') }}</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-lg-2">
                        <label class="form-label small text-muted fw-medium">{{ __('admin.per_page') }}</label>
                        <select class="form-select" wire:model.live="perPage">
                            <option value="5">5</option>
                            <option value="10">10</option>
                            <option value="15">15</option>
                            <option value="20">20</option>
                            <option value="30">30</option>
                            <option value="50">50</option>
                            <option value="75">75</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                </div>
                @if(!empty($filterEntityType))
                <div class="row g-3 mt-2">
                    <div class="col-12 col-md-6 col-lg-4">
                        <label class="form-label small text-muted fw-medium">{{ ucfirst($filterEntityType) }}</label>
                        <select class="form-select" wire:model.live="filterEntityId">
                            <option value="">All {{ ucfirst($filterEntityType) }}s</option>
                            @if($filterEntityType === 'keyword')
                            @foreach($keywords as $keyword)
                            <option value="{{ $keyword->id }}">{{ $keyword->phrase }}</option>
                            @endforeach
                            @elseif($filterEntityType === 'competitor')
                            @foreach($competitors as $competitor)
                            <option value="{{ $competitor->id }}">{{ $competitor->name }} ({{ ucfirst($competitor->relationship_type) }})</option>
                            @endforeach
                            @endif
                        </select>
                    </div>
                </div>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">{{ __('admin.ai_summarization_history') }}</h5>
                    <small class="text-muted">
                        <div class="text-muted small">
                            {{ __('admin.total') }}: {{ $summarizationLogs->total() ?? 0 }} {{ __('admin.entries') }} |
                            Showing: {{ $summarizationLogs->count() }} results
                        </div>
                    </small>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="border-0 px-4 py-3 text-muted fw-medium">
                                    <a href="#" wire:click.prevent="sortBy('created_at')" class="text-decoration-none text-dark fw-medium">
                                        Date
                                        @if($sortBy === 'created_at')
                                        <svg class="ms-1" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M{{ $sortDirection === 'asc' ? '7 14l5-5 5 5' : '7 10l5 5 5-5' }}"></path>
                                        </svg>
                                        @endif
                                    </a>
                                </th>
                                <th class="border-0 px-4 py-3 text-muted fw-medium">
                                    <a href="#" wire:click.prevent="sortBy('summary')" class="text-decoration-none text-dark fw-medium">
                                        Summary
                                        @if($sortBy === 'summary')
                                        <svg class="ms-1" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M{{ $sortDirection === 'asc' ? '7 14l5-5 5 5' : '7 10l5 5 5-5' }}"></path>
                                        </svg>
                                        @endif
                                    </a>
                                </th>
                                <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.details') }}</th>
                                <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.cost_tokens') }}</th>
                                <th class="border-0 px-4 py-3 text-muted fw-medium text-center">{{ __('admin.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($summarizationLogs as $log)
                            <tr class="border-bottom border-opacity-25">
                                <td class="px-3 py-3 small text-muted">{{ $log->created_at->format('M d, Y H:i') }}</td>
                                <td class="px-3 py-3">
                                    <p class="mb-1 fw-semibold text-dark lh-base">{{ Str::limit($log->summary, 120) }}</p>
                                    <span class="badge bg-light text-dark border border-opacity-25 rounded-pill px-2 py-1 small">
                                        {{ ucfirst($log->length) }} | {{ ucfirst(str_replace('_', ' ', $log->format)) }}
                                    </span>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill px-2 py-1 small">
                                        {{ $log->word_count }} words
                                    </span>
                                </td>
                                <td class="px-3 py-3">
                                    <div class="small text-muted mb-1">
                                        <span class="fw-medium">{{ __('admin.prompt') }}:</span> {{ Str::limit($log->prompt, 50) }}
                                    </div>
                                    <div class="small text-muted mb-1">
                                        <span class="fw-medium">{{ __('admin.date_range') }}:</span> {{ $log->date_from->format('M d, Y') }} - {{ $log->date_to->format('M d, Y') }}
                                    </div>
                                    <div class="small text-muted">
                                        <span class="fw-medium">{{ __('admin.generated_by') }}:</span> {{ $log->user->name ?? 'N/A' }}
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-end">
                                    <div class="fw-semibold text-dark small">{{ number_format($log->cost_estimate, 4) }} USD</div>
                                    <div class="text-muted small">{{ number_format($log->tokens_used) }} tokens</div>
                                    <div class="text-muted small">({{ $log->processing_time }}s)</div>
                                </td>
                                <td class="px-3 py-3 text-center">
                                    <div class="d-flex align-items-center justify-content-center gap-1">
                                        @can('summarization_logs.view')
                                        <button class="btn btn-link p-0 text-primary" wire:click="showSummaryDetails('{{ $log->id }}')" title="{{ __('admin.view_full_details') }}">
                                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                            </svg>
                                        </button>
                                        @endcan
                                        @can('summarization_logs.delete')
                                        <button class="btn btn-link p-0 text-danger" wire:click.prevent="$dispatch('showConfirmation', {
                                                title: '{{__('Delete Summary Log')}}',
                                                message: '{{__('Are you sure you want to delete this summarization log? This action cannot be undone.')}}',
                                                confirmText: '{{__('Delete')}}',
                                                confirmClass: 'btn-danger',
                                                cancelText: '{{__('Cancel')}}',
                                                cancelClass: 'btn-light text-dark',
                                                iconClass: 'text-danger icon-xs',
                                                iconPath: 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                                                action: 'deleteLog',
                                                parameters: ['{{$log->id}}'],
                                            })" title="Delete">
                                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                            </svg>
                                        </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">No summarization logs found.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white">
                {{ $summarizationLogs->links() }}
            </div>
        </div>
      
        @include('livewire.captured-data.partials.summarization-log-modal')

        <script>
            function copySummaryToClipboard() {
                const summaryContent = document.querySelector('.card-body .lh-lg.fs-6').innerText;
                navigator.clipboard.writeText(summaryContent).then(() => {
                    Livewire.dispatch('showToast', {
                        message: 'Summary copied to clipboard!',
                        type: 'success'
                    });
                }).catch(err => {
                    Livewire.dispatch('showToast', {
                        message: 'Failed to copy summary.',
                        type: 'error'
                    });
                    console.error('Failed to copy text: ', err);
                });
            }
        </script>

        {{-- AI Summarizer Child Component --}}
        @livewire(\App\Livewire\CapturedData\Summarizer::class)

        @push('scripts')
        <script>
            // Function to copy the summary from the details modal
            function copySummaryToClipboard() {
                const summaryText = @js($selectedLog->summary ?? ''); // Use $selectedLog->summary
                if (!summaryText) return;

                navigator.clipboard.writeText(summaryText).then(() => {
                    Livewire.dispatch('showToast', {
                        message: 'Summary copied to clipboard!',
                        type: 'success'
                    });
                }).catch(() => {
                    // Fallback for older browsers or security restrictions
                    const textArea = document.createElement('textarea');
                    textArea.value = summaryText;
                    document.body.appendChild(textArea);
                    textArea.select();
                    document.execCommand('copy');
                    document.body.removeChild(textArea);
                    Livewire.dispatch('showToast', {
                        message: 'Summary copied to clipboard!',
                        type: 'success'
                    });
                });
            }
        </script>
        @endpush
    </div>