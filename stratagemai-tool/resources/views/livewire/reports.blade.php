<div>
    {{-- Reports Management Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 mb-1">{{ __('reports.title') }}</h2>
            <p class="text-muted mb-0">{{ __('reports.subtitle') }}</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#reportGeneratorModal">
                <i class="bi bi-plus-circle me-2"></i>
                {{ __('reports.generate_new_report') }}
            </button>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-primary bg-opacity-10 p-3 rounded">
                                <i class="bi bi-file-earmark-text text-primary fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="mb-1">{{ __('reports.total_reports') }}</h6>
                            <div class="d-flex align-items-center">
                                <span class="h5 mb-0 me-2">{{ $stats['total_reports'] }}</span>
                                <small class="text-muted">{{ __('reports.total_reports_count') }}</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-success bg-opacity-10 p-3 rounded">
                                <i class="bi bi-database text-success fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="mb-1">{{ __('reports.data_points') }}</h6>
                            <div class="d-flex align-items-center">
                                <span class="h5 mb-0 me-2">{{ number_format($stats['data_points']) }}</span>
                                <small class="text-muted">{{ __('reports.data_points') }}</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-warning bg-opacity-10 p-3 rounded">
                                <i class="bi bi-clock text-warning fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="mb-1">{{ __('reports.scheduled') }}</h6>
                            <div class="d-flex align-items-center">
                                <span class="h5 mb-0 me-2">{{ $stats['scheduled_reports'] }}</span>
                                <small class="text-muted">{{ __('reports.scheduled') }}</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-info bg-opacity-10 p-3 rounded">
                                <i class="bi bi-download text-info fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="mb-1">{{ __('reports.download') }}</h6>
                            <div class="d-flex align-items-center">
                                <span class="h5 mb-0 me-2">{{ $stats['downloads'] }}</span>
                                <small class="text-muted">{{ __('reports.download') }}</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="search" class="form-label">{{ __('reports.search') }}</label>
                    <input type="text" class="form-control" wire:model.live="search" placeholder="{{ __('reports.search_reports') }}">
                </div>
                <div class="col-md-2">
                    <label for="typeFilter" class="form-label">{{ __('reports.type') }}</label>
                    <select class="form-select" wire:model.live="typeFilter">
                        <option value="">{{ __('reports.all_types') }}</option>
                        <option value="competitive_analysis">{{ __('reports.competitive_analysis') }}</option>
                        <option value="keyword_performance">{{ __('reports.keyword_performance') }}</option>
                        <option value="sentiment_analysis">{{ __('reports.sentiment_analysis') }}</option>
                        <option value="trend_analysis">{{ __('reports.trend_analysis') }}</option>
                        <option value="executive_summary">{{ __('reports.executive_summary') }}</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="statusFilter" class="form-label">{{ __('reports.status') }}</label>
                    <select class="form-select" wire:model.live="statusFilter">
                        <option value="">{{ __('reports.all_status') }}</option>
                        <option value="completed">{{ __('reports.completed') }}</option>
                        <option value="processing">{{ __('reports.processing') }}</option>
                        <option value="failed">{{ __('reports.failed') }}</option>
                        <option value="draft">{{ __('reports.draft') }}</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="dateRange" class="form-label">{{ __('reports.period') }}</label>
                    <select class="form-select" wire:model.live="dateRange">
                        <option value="7">{{ __('reports.last_7_days') }}</option>
                        <option value="30">{{ __('reports.last_30_days') }}</option>
                        <option value="90">{{ __('reports.last_quarter') }}</option>
                        <option value="365">{{ __('reports.last_year') }}</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-outline-secondary w-100" wire:click="resetFilters">
                        {{ __('reports.reset_filters') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Reports Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-bottom-0">
            <h6 class="mb-0">{{ __('reports.intelligence_reports') }}</h6>
        </div>
        <div class="card-body p-0">
            @if($reports->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="border-0">{{ __('reports.report') }}</th>
                                <th class="border-0">{{ __('reports.type') }}</th>
                                <th class="border-0">{{ __('reports.status') }}</th>
                                <th class="border-0">{{ __('reports.period') }}</th>
                                <th class="border-0">{{ __('reports.created') }}</th>
                                <th class="border-0">{{ __('reports.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($reports as $report)
                            <tr>
                                <td>
                                    <div>
                                        <h6 class="mb-1">{{ $report->title }}</h6>
                                        <small class="text-muted">{{ $report->description }}</small>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-primary bg-opacity-10 text-primary">
                                        {{ __('reports.' . $report->type) }}
                                    </span>
                                </td>
                                <td>
                                    @if($report->status === 'completed')
                                        <span class="badge bg-success">{{ __('reports.completed') }}</span>
                                    @elseif($report->status === 'processing')
                                        <span class="badge bg-warning">{{ __('reports.processing') }}</span>
                                    @elseif($report->status === 'failed')
                                        <span class="badge bg-danger">{{ __('reports.failed') }}</span>
                                    @else
                                        <span class="badge bg-secondary">{{ __('reports.draft') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <small class="text-muted">
                                        {{ $report->period_start->format('M j') }} - {{ $report->period_end->format('M j, Y') }}
                                    </small>
                                </td>
                                <td>
                                    <small class="text-muted">{{ $report->created_at->diffForHumans() }}</small>
                                </td>
                                <td>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                            {{ __('reports.actions') }}
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li><a class="dropdown-item" href="#"><i class="bi bi-eye me-2"></i>{{ __('reports.view_report') }}</a></li>
                                            <li><a class="dropdown-item" href="#"><i class="bi bi-download me-2"></i>{{ __('reports.download_report') }}</a></li>
                                            <li><a class="dropdown-item" href="#"><i class="bi bi-share me-2"></i>{{ __('reports.share_report') }}</a></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item text-danger" href="#"><i class="bi bi-trash me-2"></i>{{ __('reports.delete_report') }}</a></li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                
                <div class="card-footer bg-transparent border-top-0">
                    {{ $reports->links() }}
                </div>
            @else
                <div class="text-center py-5">
                    <div class="mb-3">
                        <i class="bi bi-file-earmark-text text-muted" style="font-size: 3rem;"></i>
                    </div>
                    <h6 class="text-muted mb-2">{{ __('reports.no_reports_found') }}</h6>
                    <p class="text-muted mb-3">{{ __('reports.try_adjusting_filters') }}</p>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#reportGeneratorModal">
                        {{ __('reports.create_first_report') }}
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>

    {{-- Reports Table --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-bottom-0">
            <h6 class="mb-0">{{ __('reports.intelligence_reports') }}</h6>
        </div>
        <div class="card-body p-0">
            @if($reports->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="border-0">{{ __('reports.report') }}</th>
                                <th class="border-0">{{ __('reports.type') }}</th>
                                <th class="border-0">{{ __('reports.status') }}</th>
                                <th class="border-0">{{ __('reports.period') }}</th>
                                <th class="border-0">{{ __('reports.created') }}</th>
                                <th class="border-0">{{ __('reports.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($reports as $report)
                            <tr>
                                <td>
                                    <div>
                                        <h6 class="mb-1">{{ $report->title }}</h6>
                                        <small class="text-muted">{{ $report->description }}</small>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-primary bg-opacity-10 text-primary">
                                        {{ __('reports.' . $report->type) }}
                                    </span>
                                </td>
                                <td>
                                    @if($report->status === 'completed')
                                        <span class="badge bg-success">{{ __('reports.completed') }}</span>
                                    @elseif($report->status === 'processing')
                                        <span class="badge bg-warning">{{ __('reports.processing') }}</span>
                                    @elseif($report->status === 'failed')
                                        <span class="badge bg-danger">{{ __('reports.failed') }}</span>
                                    @else
                                        <span class="badge bg-secondary">{{ __('reports.draft') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <small class="text-muted">
                                        {{ $report->period_start->format('M j') }} - {{ $report->period_end->format('M j, Y') }}
                                    </small>
                                </td>
                                <td>
                                    <small class="text-muted">{{ $report->created_at->diffForHumans() }}</small>
                                </td>
                                <td>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                            {{ __('reports.actions') }}
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li><a class="dropdown-item" href="#"><i class="bi bi-eye me-2"></i>{{ __('reports.view_report') }}</a></li>
                                            <li><a class="dropdown-item" href="#"><i class="bi bi-download me-2"></i>{{ __('reports.download_report') }}</a></li>
                                            <li><a class="dropdown-item" href="#"><i class="bi bi-share me-2"></i>{{ __('reports.share_report') }}</a></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item text-danger" href="#"><i class="bi bi-trash me-2"></i>{{ __('reports.delete_report') }}</a></li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                
                <div class="card-footer bg-transparent border-top-0">
                    {{ $reports->links() }}
                </div>
            @else
                <div class="text-center py-5">
                    <div class="mb-3">
                        <i class="bi bi-file-earmark-text text-muted" style="font-size: 3rem;"></i>
                    </div>
                    <h6 class="text-muted mb-2">{{ __('reports.no_reports_found') }}</h6>
                    <p class="text-muted mb-3">{{ __('reports.try_adjusting_filters') }}</p>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#reportGeneratorModal">
                        {{ __('reports.create_first_report') }}
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>
