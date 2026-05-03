<div class="container-fluid p-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h4 text-dark fw-bold mb-1">{{ __('admin.data_sources') }}</h1>
            <p class="text-muted small mb-0">{{ __('admin.sources_description') }}</p>
        </div>
        @can('source.create')
        <button class="btn btn-primary d-flex align-items-center gap-2 px-3 py-2 fw-semibold" wire:click="openModal">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
            </svg>
            {{ __('admin.add_new_source') }}
        </button>
        @endcan
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-primary bg-opacity-10 p-2 rounded">
                                <svg class="text-primary" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9.25 10A1 1 0 008.25 9H6.75A1 1 0 005.75 10L5.25 17M13 17L12.5 10A1 1 0 0011.5 9H10.5A1 1 0 009.5 10L9 17M16.75 17L16.25 10A1 1 0 0015.25 9H14.25A1 1 0 0013.25 10L12.75 17M2 8h20M7 2h10M4 21h16a2 2 0 002-2V5a2 2 0 00-2-2H4a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.total_sources') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ is_array($sources) ? count($sources) : ($sources->total() ?? 0) }}</div>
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
                                <svg class="text-success" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.website_sources') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $sources->where('type', 'website')->count() }}</div>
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
                                <svg class="text-info" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-2.414-2.414A1 1 0 0015.586 6H7a2 2 0 00-2 2v11a2 2 0 002 2z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.api_sources') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $sources->where('type', 'api')->count() }}</div>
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
                                <svg class="text-danger" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 5c-.754 0-1.488.293-2.043.854A2.997 2.997 0 003 8v8c0 1.657 1.343 3 3 3h12c1.657 0 3-1.343 3-3V8c0-1.657-1.343-3-3-3H6zm0 0V4a1 1 0 011-1h10a1 1 0 011 1v1M12 18h.01M16 8H8"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.rss_social_sources') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $sources->whereIn('type', ['rss', 'social_media'])->count() }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Reachability Statistics -->
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-success bg-opacity-10 p-2 rounded">
                                <svg class="text-success" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.reachable_sources') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $sources->where('is_reachable', true)->count() }}</div>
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
                            <div class="bg-warning bg-opacity-10 p-2 rounded">
                                <svg class="text-warning" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.34 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.unreachable_sources') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $sources->where('is_reachable', false)->count() }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-6">
            <div class="card border-0 shadow-sm">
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
                            <div class="text-muted small">{{ __('admin.last_checked') }}</div>
                            <div class="h4 mb-0 fw-bold">
                                @php
                                $lastChecked = $sources->whereNotNull('last_reachability_check')->sortByDesc('last_reachability_check')->first();
                                @endphp
                                @if($lastChecked && $lastChecked->last_reachability_check)
                                {{ $lastChecked->last_reachability_check->diffForHumans() }}
                                @else
                                {{ __('admin.never') }}
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Reachability Status Summary -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <h6 class="fw-semibold mb-3">{{ __('admin.reachability_overview') }}</h6>
                    <div class="d-flex flex-wrap gap-3">
                        @php
                        $totalSources = $sources->count();
                        $reachableSources = $sources->where('is_reachable', true)->count();
                        $unreachableSources = $sources->where('is_reachable', false)->count();
                        $uncheckedSources = $sources->whereNull('last_reachability_check')->count();
                        $staleSources = $sources->filter(function($source) {
                        if (!$source->last_reachability_check) return false;
                        return now()->diffInMinutes($source->last_reachability_check) > 30;
                        })->count();
                        @endphp

                        <div class="d-flex align-items-center gap-2">
                            <div class="bg-success rounded-circle" style="width: 12px; height: 12px;"></div>
                            <span class="small">{{ __('admin.reachable') }}: <strong>{{ $reachableSources }}</strong></span>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <div class="bg-danger rounded-circle" style="width: 12px; height: 12px;"></div>
                            <span class="small">{{ __('admin.unreachable') }}: <strong>{{ $unreachableSources }}</strong></span>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <div class="bg-warning rounded-circle" style="width: 12px; height: 12px;"></div>
                            <span class="small">{{ __('admin.unchecked') }}: <strong>{{ $uncheckedSources }}</strong></span>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <div class="bg-info rounded-circle" style="width: 12px; height: 12px;"></div>
                            <span class="small">{{ __('admin.stale') }}: <strong>{{ $staleSources }}</strong></span>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <h6 class="fw-semibold mb-3">{{ __('admin.health_score') }}</h6>
                    @php
                    $healthPercentage = $totalSources > 0 ? round(($reachableSources / $totalSources) * 100, 1) : 0;
                    $healthColor = $healthPercentage >= 90 ? 'success' : ($healthPercentage >= 75 ? 'info' : ($healthPercentage >= 50 ? 'warning' : 'danger'));
                    $healthStatus = $healthPercentage >= 90 ? __('admin.excellent') : ($healthPercentage >= 75 ? __('admin.good') : ($healthPercentage >= 50 ? __('admin.fair') : __('admin.poor')));
                    @endphp

                    <div class="d-flex align-items-center gap-3">
                        <div class="flex-grow-1">
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-{{ $healthColor }}" role="progressbar"
                                    style="width: {{ $healthPercentage }}%"
                                    aria-valuenow="{{ $healthPercentage }}"
                                    aria-valuemin="0"
                                    aria-valuemax="100">
                                </div>
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="h5 mb-0 fw-bold text-{{ $healthColor }}">{{ $healthPercentage }}%</div>
                            <small class="text-muted">{{ $healthStatus }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6 col-lg-{{ $isSuperAdmin ? '4' : '6' }}">
                    <label class="form-label small text-muted fw-medium">{{ __('app.search') }}</label>
                    <div class="position-relative">
                        <svg class="position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <input type="text" class="form-control ps-5" placeholder="{{ __('admin.search_names_urls_endpoints') }}"
                            wire:model.live.debounce.500ms="search">
                    </div>
                </div>
                @if($isSuperAdmin)
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label small text-muted fw-medium">{{ __('app.service') }}</label>
                    <select class="form-select" wire:model.live="serviceFilter">
                        <option value="">{{ __('admin.all_services') }}</option>
                        @foreach ($services as $service)
                        <option value="{{ $service->id }}">{{ $service->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="col-12 col-md-6 col-lg-{{ $isSuperAdmin ? '2' : '3' }}">
                    <label class="form-label small text-muted fw-medium">{{ __('app.type') }}</label>
                    <select class="form-select" wire:model.live="typeFilter">
                        <option value="">{{ __('admin.all_types') }}</option>
                        <option value="web_scrape">{{ __('admin.web_scraping') }}</option>
                        <option value="news_api">{{ __('admin.news_api') }}</option>
                        <option value="rss_feed">{{ __('admin.rss_feed') }}</option>
                        <option value="social_media_api">{{ __('admin.social_media_api') }}</option>
                        <option value="api_integration">{{ __('admin.api_integration') }}</option>
                        <option value="document_monitor">{{ __('admin.document_monitor') }}</option>
                    </select>
                </div>
                {{-- If you add an 'is_active' column to your Source model, uncomment the status filter --}}
                {{--
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label small text-muted fw-medium">Status</label>
                    <select class="form-select" wire:model.live="statusFilter">
                        <option value="">All Statuses</option>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                --}}
                <div class="col-12 col-lg-{{ $isSuperAdmin ? '2' : '3' }}">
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
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom">
            <div class="d-flex justify-content-between align-items-center py-2">
                <h5 class="card-title mb-0">{{ __('admin.sources_list') }}</h5>
                <div class="d-flex align-items-center gap-3">
                    @can('source.edit')
                    <button class="btn btn-outline-info btn-sm d-flex align-items-center gap-2"
                        wire:click="checkAllReachability"
                        wire:loading.attr="disabled"
                        wire:loading.class="disabled">
                        <svg wire:loading.remove width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                        </svg>
                        <svg wire:loading width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                        </svg>
                        {{ __('admin.check_all_reachability') }}
                    </button>
                    @endcan
                    <small class="text-muted">{{ $sources->total() }} {{ __('admin.total_entries') }}</small>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="border-0 px-4 py-3">
                                <div class="d-flex align-items-center gap-2">
                                    <a href="#" wire:click.prevent="sortBy('name')" class="text-decoration-none text-dark fw-medium">
                                        {{ __('app.name') }}
                                        @if($sortBy === 'name')
                                        <svg class="ms-1" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M{{ $sortDirection === 'asc' ? '7 14l5-5 5 5' : '7 10l5 5 5-5' }}"></path>
                                        </svg>
                                        @endif
                                    </a>
                                </div>
                            </th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('app.type') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.base_url') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.endpoint') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.max_results') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('app.status') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.reachability') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sources as $source)
                        <tr class="border-bottom border-opacity-25">
                            <td class="px-4 py-3">
                                <div class="fw-medium text-dark">{{ $source->name }}</div>
                                <small class="text-muted small">{{ $source->base_url }}</small>
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25">
                                    {{ ucfirst(str_replace('_', ' ', $source->type)) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                @if($source->base_url)
                                <a href="{{ $source->base_url }}" target="_blank" class="text-decoration-none text-primary d-flex align-items-center gap-1">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                                    </svg>
                                    {{ __('admin.visit') }}
                                </a>
                                @else
                                <span class="text-muted">{{ __('app.na') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-muted">{{ $source->endpoint_path ?: __('app.na') }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-muted">{{ $source->max_results_per_source }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge bg-{{ $source->is_active ? 'success' : 'danger' }} bg-opacity-10 text-{{ $source->is_active ? 'success' : 'danger' }} border border-{{ $source->is_active ? 'success' : 'danger' }} border-opacity-25">
                                    {{ $source->is_active ? __('app.active') : __('app.inactive') }}
                                </span>
                            </td>

                            <td class="px-4 py-3">
                                @if($source->is_active)
                                @if($source->is_reachable === true)
                                <div class="d-flex align-items-center gap-2 flex-column">
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                                        <svg class="me-1" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        {{ __('admin.reachable') }}
                                    </span>
                                    @if($source->last_reachability_check)
                                    <small class="text-muted d-block mt-1">
                                        {{ __('admin.checked') }}: {{ $source->last_reachability_check->diffForHumans() }}
                                    </small>
                                    @endif
                                </div>
                                @elseif($source->is_reachable === false)
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">
                                        <svg class="me-1" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                        {{ __('admin.unreachable') }}
                                    </span>
                                    @if($source->reachability_error)
                                    <small class="text-danger d-block mt-1" title="{{ $source->reachability_error }}">
                                        {{ Str::limit($source->reachability_error, 50) }}
                                    </small>
                                    @endif
                                </div>
                                @else
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25">
                                        <svg class="me-1" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        {{ __('admin.unknown') }}
                                    </span>
                                    <small class="text-muted d-block mt-1">
                                        {{ __('admin.never_checked') }}
                                    </small>
                                </div>
                                @endif
                                @else
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25">
                                    {{ __('admin.inactive') }}
                                </span>
                                @endif
                            </td>

                            <td class="px-4 py-3">
                                <div class="d-flex align-items-center justify-content-center gap-1">
                                    @can('source.edit')
                                    <button class="btn btn-link p-0 text-muted" wire:click="openModal('{{ $source->id }}')" title="{{ __('app.edit') }}">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </button>
                                    @endcan

                                    @can('source.edit')
                                    <button class="btn btn-link p-0 text-{{ $source->is_active ? 'warning' : 'success' }}"
                                        wire:click="toggleStatus('{{ $source->id }}')"
                                        title="{{ $source->is_active ? __('admin.deactivate') : __('admin.activate') }}">
                                        @if($source->is_active)
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        @else
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h1m4 0h1m-6-4h.01M19 10h.01M12 18h.01M5 10h.01M12 3a9 9 0 100 18 9 9 0 000-18z"></path>
                                        </svg>
                                        @endif
                                    </button>
                                    @endcan

                                    @can('source.edit')
                                    <button class="btn btn-link p-0 text-info"
                                        wire:click="checkReachability('{{ $source->id }}')"
                                        title="{{ __('admin.check_reachability') }}">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                        </svg>
                                    </button>
                                    @endcan

                                    @can('source.delete')
                                    <button class="btn btn-link p-0 text-danger" wire:click.prevent="$dispatch('showConfirmation', {
                                                title: '{{__('Delete :name', ['name' => $source->name])}}',
                                                message: '{{__('Are you sure you want to delete :name ? This action cannot be undone.',['name' => $source->name])}}',
                                                confirmText: '{{__('Delete')}}',
                                                confirmClass: 'btn-danger',
                                                cancelText: '{{__('Cancel')}}',
                                                cancelClass: 'btn-light text-dark',
                                                iconClass: 'text-danger icon-xs',
                                                iconPath: 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                                                action: 'delete',
                                                parameters: ['{{$source->id}}'],
                                            })" title="{{ __('app.delete') }}">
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
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9.25 10A1 1 0 008.25 9H6.75A1 1 0 005.75 10L5.25 17M13 17L12.5 10A1 1 0 0011.5 9H10.5A1 1 0 009.5 10L9 17M16.75 17L16.25 10A1 1 0 0015.25 9H14.25A1 1 0 0013.25 10L12.75 17M2 8h20M7 2h10M4 21h16a2 2 0 002-2V5a2 2 0 00-2-2H4a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                    </svg>
                                    <p class="mb-0 fw-medium">{{ __('admin.no_data_sources_found') }}</p>
                                    <p class="small text-muted">{{ __('admin.try_adjusting_search_or_add_source') }}</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($sources->hasPages())
        <div class="card-footer bg-white border-top">
            {{ $sources->links() }}
        </div>
        @endif
    </div>

    @include('livewire.admin.sources.partials.modal')
</div>