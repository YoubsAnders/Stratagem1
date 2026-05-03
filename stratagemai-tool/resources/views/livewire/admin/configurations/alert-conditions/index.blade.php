<div class="container-fluid p-4 py-3">
    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h4 text-dark fw-bold mb-1">{{ __('admin.alert_conditions') }}</h1>
            <p class="text-muted small mb-0">{{ __('admin.manage_alert_sending_conditions') }}</p>
        </div>
        @can('alert_conditions.create')
        <button class="btn btn-primary d-flex align-items-center gap-2 px-3 py-2 fw-semibold" wire:click="openModal">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
            </svg>
            {{ __('admin.add_new_alert_condition') }}
        </button>
        @endcan
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-primary bg-opacity-10 p-2 rounded">
                                <svg class="text-primary" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.total_conditions') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $conditions->total() ?? 0 }}</div>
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
                            <div class="text-muted small">{{ __('admin.active_conditions') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $conditions->where('is_active', true)->count() }}</div>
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.condition_types') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $conditions->groupBy('condition_type')->count() }}</div>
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.high_severity') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $conditions->where('severity', 'high')->count() }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6 col-lg-{{ $isSuperAdmin ? '3' : '4' }}">
                    <label class="form-label small text-muted fw-medium">{{ __('app.search') }}</label>
                    <div class="position-relative">
                        <svg class="position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <input type="text" class="form-control ps-5" placeholder="{{ __('admin.search_alert_conditions') }}"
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
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label small text-muted fw-medium">{{ __('admin.condition_type') }}</label>
                    <select class="form-select" wire:model.live="conditionTypeFilter">
                        <option value="">{{ __('admin.all_types') }}</option>
                        <option value="sentiment">{{ __('admin.sentiment') }}</option>
                        <option value="entity">{{ __('admin.entity') }}</option>
                        <option value="topic">{{ __('admin.topic') }}</option>
                        <option value="keyword">{{ __('admin.keyword') }}</option>
                        <option value="combination">{{ __('admin.combination') }}</option>
                        <option value="metadata">{{ __('admin.metadata') }}</option>
                    </select>
                </div>
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label small text-muted fw-medium">{{ __('admin.severity') }}</label>
                    <select class="form-select" wire:model.live="severityFilter">
                        <option value="">{{ __('admin.all_severities') }}</option>
                        <option value="low">{{ __('admin.low') }}</option>
                        <option value="medium">{{ __('admin.medium') }}</option>
                        <option value="high">{{ __('admin.high') }}</option>
                        <option value="critical">{{ __('admin.critical') }}</option>
                    </select>
                </div>
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label small text-muted fw-medium">{{ __('app.status') }}</label>
                    <select class="form-select" wire:model.live="statusFilter">
                        <option value="">{{ __('admin.all_statuses') }}</option>
                        <option value="1">{{ __('app.active') }}</option>
                        <option value="0">{{ __('app.inactive') }}</option>
                    </select>
                </div>
                <div class="col-12 col-md-6 col-lg-1">
                    <label class="form-label small text-muted fw-medium">{{ __('admin.per_page') }}</label>
                    <select class="form-select" wire:model.live="perPage">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Table Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom">
            <div class="d-flex justify-content-between align-items-center py-2">
                <h5 class="card-title mb-0">{{ __('admin.alert_conditions_list') }}</h5>
                <small class="text-muted">{{ $conditions->total() }} {{ __('admin.total_conditions') }}</small>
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
                                        {{ __('admin.condition_name') }}
                                        @if($sortBy === 'name')
                                        <svg class="ms-1" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M{{ $sortDirection === 'asc' ? '7 14l5-5 5 5' : '7 10l5 5 5-5' }}"></path>
                                        </svg>
                                        @endif
                                    </a>
                                </div>
                            </th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.type') }}</th>
                            <th class="border-0 px-4 py-3">
                                <div class="d-flex align-items-center gap-2">
                                    <a href="#" wire:click.prevent="sortBy('severity')" class="text-decoration-none text-dark fw-medium">
                                        {{ __('admin.severity') }}
                                        @if($sortBy === 'severity')
                                        <svg class="ms-1" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M{{ $sortDirection === 'asc' ? '7 14l5-5 5 5' : '7 10l5 5 5-5' }}"></path>
                                        </svg>
                                        @endif
                                    </a>
                                </div>
                            </th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.threshold') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('app.status') }}</th>
                            <th class="border-0 px-4 py-3">
                                <div class="d-flex align-items-center gap-2">
                                    <a href="#" wire:click.prevent="sortBy('created_at')" class="text-decoration-none text-dark fw-medium">
                                        {{ __('app.created') }}
                                        @if($sortBy === 'created_at')
                                        <svg class="ms-1" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M{{ $sortDirection === 'asc' ? '7 14l5-5 5 5' : '7 10l5 5 5-5' }}"></path>
                                        </svg>
                                        @endif
                                    </a>
                                </div>
                            </th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('app.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($conditions as $condition)
                        <tr class="border-bottom border-opacity-25">
                            <td class="px-4 py-3">
                                <div class="fw-medium text-dark">{{ $condition->name }}</div>
                                @if($condition->description)
                                <div class="small text-muted">{{ Str::limit($condition->description, 50) }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25">
                                    {{ ucfirst($condition->condition_type) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge bg-{{ 
                                    $condition->severity === 'critical' ? 'danger' : 
                                    ($condition->severity === 'high' ? 'warning' : 
                                    ($condition->severity === 'medium' ? 'info' : 'success'))
                                }} bg-opacity-10 text-{{ 
                                    $condition->severity === 'critical' ? 'danger' : 
                                    ($condition->severity === 'high' ? 'warning' : 
                                    ($condition->severity === 'medium' ? 'info' : 'success'))
                                }} border border-{{ 
                                    $condition->severity === 'critical' ? 'danger' : 
                                    ($condition->severity === 'high' ? 'warning' : 
                                    ($condition->severity === 'medium' ? 'info' : 'success'))
                                }} border-opacity-25">
                                    {{ ucfirst($condition->severity) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                @if($condition->threshold_type !== 'none')
                                <span class="small text-muted">
                                    {{ ucfirst(str_replace('_', ' ', $condition->threshold_type)) }}:
                                    {{ $condition->threshold_value }}
                                    @if($condition->threshold_type === 'time_window')
                                    mins
                                    @endif
                                </span>
                                @else
                                <span class="small text-muted">{{ __('admin.immediate') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge bg-{{ $condition->is_active ? 'success' : 'danger' }} bg-opacity-10 text-{{ $condition->is_active ? 'success' : 'danger' }} border border-{{ $condition->is_active ? 'success' : 'danger' }} border-opacity-25">
                                    {{ $condition->is_active ? __('app.active') : __('app.inactive') }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-muted small">{{ $condition->created_at->format(__('common.date_format_short')) }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="d-flex align-items-center justify-content-center gap-1">
                                    @can('alert_conditions.edit')
                                    <button class="btn btn-link p-0 text-muted" wire:click="openModal({{ $condition->id }})" title="{{ __('app.edit') }}">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </button>
                                    @endcan
                                    @can('alert_conditions.edit')
                                    <button class="btn btn-link p-0 text-{{ $condition->is_active ? 'warning' : 'success' }}" wire:click="toggleStatus({{ $condition->id }})" title="{{ $condition->is_active ? __('admin.deactivate') : __('admin.activate') }}">
                                        @if($condition->is_active)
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
                                    @can('alert_conditions.delete')
                                    <button class="btn btn-link p-0 text-danger" wire:click.prevent="$dispatch('showConfirmation', {
                                                title: '{{__('Delete :name', ['name' => $condition->name])}}',
                                                message: '{{__('Are you sure you want to delete this data? This action cannot be undone.')}}',
                                                confirmText: '{{__('Delete')}}',
                                                confirmClass: 'btn-danger',
                                                cancelText: '{{__('Cancel')}}',
                                                cancelClass: 'btn-light text-dark',
                                                iconClass: 'text-danger icon-xs',
                                                iconPath: 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                                                action: 'delete',
                                                parameters: ['{{$condition->id}}'],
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
                            <td colspan="7" class="text-center py-5">
                                <div class="text-muted">
                                    <svg class="mb-3 opacity-50" width="48" height="48" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <p class="mb-0 fw-medium">{{ __('admin.no_alert_conditions_found') }}</p>
                                    <p class="small text-muted">{{ __('admin.try_adjusting_search_filters') }}</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($conditions->hasPages())
        <div class="card-footer bg-white border-top">
            {{ $conditions->links() }}
        </div>
        @endif
    </div>

    @include('livewire.admin.configurations.alert-conditions.partials.modal')
</div>