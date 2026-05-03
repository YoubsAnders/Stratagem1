<div class="container-fluid p-4 py-3">
    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h4 text-dark fw-bold mb-1">{{ __('reports.title') }}</h1>
            <p class="text-muted small mb-0">{{ __('reports.subtitle') }}</p>
        </div>
        @can('report.create')
        <button class="btn btn-primary d-flex align-items-center gap-2 px-3 py-2 fw-semibold"
            wire:click="$dispatch('openReportModal')">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
            </svg>
            {{ __('reports.generate_new_report') }}
        </button>
        @endcan
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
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
                            <div class="text-muted small">{{ __('reports.total_reports') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $stats['total_reports'] ?? 0 }}</div>
                            <small class="text-muted">{{ $stats['total_items'] ?? 0 }} {{ __('reports.data_points') }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-success bg-opacity-10 p-2 rounded">
                                <svg class="text-success" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('reports.completed') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $stats['completed_reports'] ?? 0 }}</div>
                            <small class="text-muted">{{ $stats['completed_percentage'] ?? 0 }}% {{ __('reports.of_total') }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-info bg-opacity-10 p-2 rounded">
                                <svg class="text-info" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('reports.scheduled') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $stats['scheduled_reports'] ?? 0 }}</div>
                            <small class="text-muted">{{ $stats['next_scheduled'] ?? __('reports.none') }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-warning bg-opacity-10 p-2 rounded">
                                <svg class="text-warning" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('reports.processing') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $stats['processing_reports'] ?? 0 }}</div>
                            <small class="text-muted">{{ $stats['processing_time'] ?? '0 min' }} {{ __('reports.avg') }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Insights Section -->
    <div class="row mb-4">
        <div class="col-md-6 mb-3 mb-md-0">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom">
                    <h6 class="mb-0">{{ __('reports.sentiment_overview') }}</h6>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-5">
                            <canvas id="sentimentChart" height="100"></canvas>
                        </div>
                        <div class="col-md-7">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">{{ __('reports.positive') }}</span>
                                <span class="fw-bold">{{ $stats['by_sentiment']['positive'] ?? 0 }} <small class="text-success">(+{{ $stats['sentiment_change']['positive'] ?? 0 }}%)</small></span>
                            </div>
                            <div class="progress mb-3" style="height: 8px;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: {{ $stats['sentiment_percent']['positive'] ?? 0 }}%" aria-valuenow="{{ $stats['sentiment_percent']['positive'] ?? 0 }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>

                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">{{ __('reports.negative') }}</span>
                                <span class="fw-bold">{{ $stats['by_sentiment']['negative'] ?? 0 }} <small class="text-danger">({{ $stats['sentiment_change']['negative'] ?? 0 }}%)</small></span>
                            </div>
                            <div class="progress mb-3" style="height: 8px;">
                                <div class="progress-bar bg-danger" role="progressbar" style="width: {{ $stats['sentiment_percent']['negative'] ?? 0 }}%" aria-valuenow="{{ $stats['sentiment_percent']['negative'] ?? 0 }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>

                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">{{ __('reports.neutral') }}</span>
                                <span class="fw-bold">{{ $stats['by_sentiment']['neutral'] ?? 0 }} <small class="text-muted">({{ $stats['sentiment_change']['neutral'] ?? 0 }}%)</small></span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-secondary" role="progressbar" style="width: {{ $stats['sentiment_percent']['neutral'] ?? 0 }}%" aria-valuenow="{{ $stats['sentiment_percent']['neutral'] ?? 0 }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom">
                    <h6 class="mb-0">{{ __('reports.content_distribution') }}</h6>
                </div>
                <div class="card-body">
                    <canvas id="contentTypeChart" height="100"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6 col-lg-{{ $isSuperAdmin ? '2' : '3' }}">
                    <label class="form-label small text-muted fw-medium">{{ __('reports.search') }}</label>
                    <div class="position-relative">
                        <svg class="position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <input type="text" class="form-control ps-5" placeholder="{{ __('reports.search_reports') }}"
                            wire:model.live.debounce.500ms="search">
                    </div>
                </div>
                @if($isSuperAdmin)
                <div class="col-12 col-md-6 col-lg-{{ $isSuperAdmin ? '2' : '3' }}">
                    <label class="form-label small text-muted fw-medium">{{ __('reports.service') }}</label>
                    <select class="form-select" wire:model.live="serviceFilter">
                        <option value="">{{ __('reports.all_services') }}</option>
                        @foreach ($services as $service)
                        <option value="{{ $service->id }}">{{ $service->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif

                <div class="col-12 col-md-6 col-lg-3">
                    <label class="form-label small text-muted fw-medium">{{ __('reports.report_type') }}</label>
                    <select class="form-select" wire:model.live="typeFilter">
                        <option value="">{{ __('reports.all_types') }}</option>
                        <option value="competitive_analysis">{{ __('reports.competitive_analysis') }}</option>
                        <option value="keyword_performance">{{ __('reports.keyword_performance') }}</option>
                        <option value="sentiment_analysis">{{ __('reports.sentiment_analysis') }}</option>
                        <option value="trend_analysis">{{ __('reports.trend_analysis') }}</option>
                        <option value="executive_summary">{{ __('reports.executive_summary') }}</option>
                    </select>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <label class="form-label small text-muted fw-medium">{{ __('reports.status') }}</label>
                    <select class="form-select" wire:model.live="statusFilter">
                        <option value="">{{ __('reports.all_status') }}</option>
                        <option value="completed">{{ __('reports.completed') }}</option>
                        <option value="processing">{{ __('reports.processing') }}</option>
                        <option value="scheduled">{{ __('reports.scheduled') }}</option>
                        <option value="failed">{{ __('reports.failed') }}</option>
                    </select>
                </div>

                <div class="col-12 col-md-6 col-lg-{{ $isSuperAdmin ? '2' : '3' }}">
                    <label class="form-label small text-muted fw-medium">{{ __('captured_data.date_range') }}</label>
                    <select class="form-select" wire:model.live="dateRange">
                        <option value="7">{{ __('reports.last_7_days') }}</option>
                        <option value="30">{{ __('reports.last_30_days') }}</option>
                        <option value="90">{{ __('reports.last_quarter') }}</option>
                        <option value="365">{{ __('reports.last_year') }}</option>
                        <option value="custom">{{ __('reports.custom_range') }}</option>
                    </select>
                </div>

                @if($dateRange === 'custom')
                <div class="col-12 col-md-6">
                    <label class="form-label small text-muted fw-medium">{{ __('reports.start_date') }}</label>
                    <input type="date" class="form-control" wire:model="startDate">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label small text-muted fw-medium">{{ __('reports.end_date') }}</label>
                    <input type="date" class="form-control" wire:model="endDate">
                </div>
                @endif

                <div class="col-12">
                    <div class="d-flex justify-content-end gap-2">
                        <button class="btn btn-outline-secondary d-flex align-items-center gap-2" wire:click="resetFilters">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                            {{ __('reports.reset_filters') }}
                        </button>
                        <button class="btn btn-primary d-flex align-items-center gap-2" wire:click="applyFilters">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                            </svg>
                            {{ __('reports.apply_filters') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Table Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">{{ __('reports.intelligence_reports') }}</h5>
                <div class="d-flex align-items-center gap-2">
                    <small class="text-muted">{{ $reports->total() }} {{ __('reports.total_reports_count') }}</small>
                    @can('report.export')
                    <button class="btn btn-sm btn-outline-success d-flex align-items-center gap-1" wire:click="exportAll">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        {{ __('reports.export') }}
                    </button>
                    @endcan
                </div>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="border-0 px-4 py-3">
                                <a href="#" wire:click.prevent="sortBy('title')" class="text-decoration-none text-dark fw-medium">
                                    {{ __('reports.report') }}
                                    @if($sortBy === 'title')
                                    <svg class="ms-1" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M{{ $sortDirection === 'asc' ? '7 14l5-5 5 5' : '7 10l5 5 5-5' }}"></path>
                                    </svg>
                                    @endif
                                </a>
                            </th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('reports.type') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('reports.period') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('reports.status') }}</th>
                            <th class="border-0 px-4 py-3">
                                <a href="#" wire:click.prevent="sortBy('created_at')" class="text-decoration-none text-dark fw-medium">
                                    {{ __('reports.created') }}
                                    @if($sortBy === 'created_at')
                                    <svg class="ms-1" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M{{ $sortDirection === 'asc' ? '7 14l5-5 5 5' : '7 10l5 5 5-5' }}"></path>
                                    </svg>
                                    @endif
                                </a>
                            </th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('reports.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reports as $report)
                        <tr class="border-bottom border-opacity-25">
                            <td class="px-4 py-3">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <svg class="text-primary" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                        </svg>
                                    </div>
                                    <div>
                                        <strong class="text-dark">{{ $report->title }}</strong>
                                        <br><small class="text-muted">{{ Str::limit($report->description, 60) }}</small>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge bg-info bg-opacity-10 text-dark border border-info border-opacity-25">{{ ucfirst(str_replace('_', ' ', $report->type)) }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <small class="text-muted">
                                    {{ $report->period_start->format('M j') }} - {{ $report->period_end->format('M j, Y') }}
                                </small>
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge bg-{{ $report->status === 'completed' ? 'success' : ($report->status === 'processing' ? 'warning' : ($report->status === 'failed' ? 'danger' : 'secondary')) }} bg-opacity-10 text-dark border border-{{ $report->status === 'completed' ? 'success' : ($report->status === 'processing' ? 'warning' : ($report->status === 'failed' ? 'danger' : 'secondary')) }} border-opacity-25">
                                    {{ ucfirst($report->status) }}
                                </span>
                                @if($report->status === 'processing')
                                <div class="progress mt-1" style="height: 3px;">
                                    <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: {{ $report->progress ?? 0 }}%"></div>
                                </div>
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $report->created_at->format('M j, Y') }}</td>
                            <td class="px-4 py-3">
                                <div class="d-flex align-items-center justify-content-center gap-1">
                                    @can('report.view')
                                    @if($report->status === 'completed')
                                    <button class="btn btn-link p-0 text-primary" wire:click="$dispatch('loadReport', {reportId: $report->id})" title="View Report">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </button>
                                    @elseif($report->status === 'processing')
                                    <button class="btn btn-link p-0 text-warning" disabled title="Processing">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                    </button>
                                    @endif
                                    @endcan

                                    @can('report.export')
                                    @if($report->status === 'completed')
                                    <button class="btn btn-link p-0 text-success" wire:click="downloadReport('{{ $report->id }}')" title="Download">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                        </svg>
                                    </button>
                                    @endif
                                    @endcan

                                    @can('report.share')
                                    <button class="btn btn-link p-0 text-info" wire:click="shareReport('{{ $report->id }}')" title="Share">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.367 2.684 3 3 0 00-5.367-2.684z"></path>
                                        </svg>
                                    </button>
                                    @endcan

                                    @can('report.delete')
                                    <button class="btn btn-link p-0 text-danger" wire:click.prevent="$dispatch('showConfirmation', {
                                                title: '{{__('Delete :name', ['name' => $report->title])}}',
                                                message: '{{__('Are you sure you want to delete this report? This action cannot be undone.')}}',
                                                confirmText: '{{__('Delete')}}',
                                                confirmClass: 'btn-danger',
                                                cancelText: '{{__('Cancel')}}',
                                                cancelClass: 'btn-light text-dark',
                                                iconClass: 'text-danger icon-xs',
                                                iconPath: 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                                                action: 'delete',
                                                parameters: ['{{$report->id}}'],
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
                            <td colspan="6" class="text-center py-5">
                                <div class="text-muted">
                                    <svg class="mb-3 opacity-50" width="48" height="48" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <p class="mb-0 fw-medium">{{ __('reports.no_reports_found') }}</p>
                                    <p class="small text-muted">{{ __('reports.try_adjusting_filters') }}</p>
                                    @can('report.create')
                                    <button class="btn btn-sm btn-primary mt-2" wire:click="$dispatch('openModal', { component: 'admin.reports.report-generator' })">
                                        {{ __('reports.create_first_report') }}
                                    </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($reports->hasPages())
        <div class="card-footer bg-white border-top">
            <div class="d-flex justify-content-between align-items-center">
                <div class="text-muted small">
                    {{ __('reports.showing_results', ['first' => $reports->firstItem(), 'last' => $reports->lastItem(), 'total' => $reports->total()]) }}
                </div>
                {{ $reports->links() }}
            </div>
        </div>
        @endif
    </div>

    @if(auth()->user()->can('report.create'))
    @livewire('admin.reports.report-generator')
    @endif

    @if(auth()->user()->can('report.share'))
    @livewire('admin.reports.share-report')
    @endif
</div>
@push('scripts')

<script>
    document.addEventListener('livewire:initialized', () => {
                // Sentiment Chart

                const sentimentData = @json($this->stats['by_sentiment'] ?? ['positive' => 0, 'negative' => 0, 'neutral' => 0]);

                const sentimentCtx = document.getElementById('sentimentChart').getContext('2d');
                const sentimentChart = new Chart(sentimentCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['{{ __('reports.positive') }}', '{{ __('reports.negative') }}', '{{ __('reports.neutral') }}'],
                        datasets: [{
                            data: [
                                sentimentData.positive || 0,
                                sentimentData.negative || 0,
                                sentimentData.neutral || 0
                            ],
                            backgroundColor: [
                                'rgba(40, 167, 69, 0.8)',
                                'rgba(220, 53, 69, 0.8)',
                                'rgba(108, 117, 125, 0.8)'
                            ],
                            borderColor: [
                                'rgba(40, 167, 69, 1)',
                                'rgba(220, 53, 69, 1)',
                                'rgba(108, 117, 125, 1)'
                            ],
                            borderWidth: 2
                        }]
                    },
                    options: {
                        cutout: '70%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                            }
                        }
                    }
                });

                    const statsByContent = @json($this->stats['by_content_type']);

                    // Content Type Chart
                    const contentTypeCtx = document.getElementById('contentTypeChart').getContext('2d');
                    const contentTypeChart = new Chart(contentTypeCtx, {
                        type: 'bar',
                        data: {
                            labels: Object.keys(statsByContent || {}).map(type =>
                                type.split('_').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ')
                            ),
                            datasets: [{
                                label: '{{ __('reports.content_types') }}',
                                data: Object.values(statsByContent || {}),
                                backgroundColor: 'rgba(13, 110, 253, 0.7)',
                                borderColor: 'rgba(13, 110, 253, 1)',
                                borderWidth: 1
                            }]
                        },
                        options: {
                            scales: {
                                y: {
                                    beginAtZero: true
                                }
                            },
                            plugins: {
                                legend: {
                                    display: false
                                }
                            }
                        }
                    });

                    // Refresh charts when Livewire updates
                    Livewire.on('updateCharts', () => {
                        sentimentChart.data.datasets[0].data = [
                            sentimentData.positive || 0,
                            sentimentData.negative || 0,
                            sentimentData.neutral || 0
                        ];
                        sentimentChart.update();

                        contentTypeChart.data.labels = Object.keys(statsByContent || {}).map(type =>
                            type.split('_').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ')
                        );
                        contentTypeChart.data.datasets[0].data = Object.values(statsByContent || {});
                        contentTypeChart.update();
                    });
                });
</script>
@endpush