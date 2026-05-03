<div class="container-fluid p-4 py-3">
    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h4 text-dark fw-bold mb-1">{{ __('alerts.title') }}</h1>
            <p class="text-muted small mb-0">{{ __('alerts.description') }}</p>
        </div>
        @can('alert.create')
        <button class="btn btn-primary d-flex align-items-center gap-2 px-3 py-2 fw-semibold" wire:click="addAlert">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
            </svg>
            {{ __('alerts.add_alert') }}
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('alerts.total_alerts') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $stats['total_alerts'] ?? 0 }}</div>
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">High Priority</div>
                            <div class="h4 mb-0 fw-bold">{{ $stats['high_priority'] ?? 0 }}</div>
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
                            <div class="text-muted small">Read Alerts</div>
                            <div class="h4 mb-0 fw-bold">{{ $alerts->where('read_at', '!=', null)->count() }}</div>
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zm-10-1h5v5l-5-5zm10-16h-5v5l5-5zm-10 1h5v5l-5-5z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">Unread Alerts</div>
                            <div class="h4 mb-0 fw-bold">{{ $stats['unread_alerts'] ?? 0 }}</div>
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
                <div class="col-12 col-md-6 col-lg-4">
                    <label class="form-label small text-muted fw-medium">Search</label>
                    <div class="position-relative">
                        <svg class="position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <input type="text" class="form-control ps-5" placeholder="Search alerts..."
                            wire:model.live.debounce.500ms="search">
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-4">
                    <label class="form-label small text-muted fw-medium">Priority</label>
                    <select class="form-select" wire:model.live="priorityFilter">
                        <option value="">All Priorities</option>
                        <option value="high">High</option>
                        <option value="medium">Medium</option>
                        <option value="low">Low</option>
                    </select>
                </div>
                <div class="col-12 col-md-6 col-lg-4">
                    <label class="form-label small text-muted fw-medium">Actions</label>
                    <button class="btn btn-outline-secondary w-100 d-flex align-items-center justify-content-center gap-2" wire:click="$refresh">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        Refresh
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Table Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Alerts List</h5>
                <small class="text-muted">{{ $alerts->count() }} total alerts</small>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="border-0 px-4 py-3">
                                <div class="d-flex align-items-center gap-2">
                                    <a href="#" wire:click.prevent="sortBy('title')" class="text-decoration-none text-dark fw-medium">
                                        Alert
                                        @if($sortBy === 'title')
                                        <svg class="ms-1" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M{{ $sortDirection === 'asc' ? '7 14l5-5 5 5' : '7 10l5 5 5-5' }}"></path>
                                        </svg>
                                        @endif
                                    </a>
                                </div>
                            </th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('alerts.priority') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('alerts.status') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('alerts.created') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('alerts.actions') }}</th>
                        </tr>
                    </thead>
            <tbody>
            @forelse ($alerts as $alert)
                <tr class="border-bottom border-opacity-25">
                    <td class="px-4 py-3">
                        <strong class="text-dark">{{ $alert->title }}</strong>
                        <br><span class="text-muted small">{{ Str::limit($alert->message, 50) }}</span>
                    </td>
                    <td class="px-4 py-3">
                        <span class="badge bg-{{ $alert->priority === 'high' ? 'danger' : ($alert->priority === 'medium' ? 'warning' : 'secondary') }} bg-opacity-10 text-dark border border-{{ $alert->priority === 'high' ? 'danger' : ($alert->priority === 'medium' ? 'warning' : 'secondary') }} border-opacity-25">
                            {{ ucfirst($alert->priority) }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <span class="badge bg-{{ $alert->read_at ? 'success' : 'secondary' }} bg-opacity-10 text-dark border border-{{ $alert->read_at ? 'success' : 'secondary' }} border-opacity-25">
                            {{ $alert->read_at ? 'Read' : 'Unread' }}
                        </span>
                    </td>
                    <td class="px-4 py-3">{{ $alert->created_at->format('M j, Y') }}</td>
                    <td class="px-4 py-3">
                        <div class="d-flex align-items-center justify-content-center gap-1">
                            @can('alert.edit')
                            @if(!$alert->read_at)
                                <button class="btn btn-link p-0 text-primary" wire:click="markAsRead({{ $alert->id }})" title="Mark as Read">
                                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </button>
                            @endif
                            @endcan
                            @can('alert.view')
                            <button class="btn btn-link p-0 text-info" wire:click="showDetails({{ $alert->id }})" title="View Details">
                                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                            </button>
                            @endcan
                            @can('alert.delete')
                            <button class="btn btn-link p-0 text-danger"
                                    wire:click="delete({{ $alert->id }})"
                                    onclick="return confirm('Are you sure you want to delete this alert?')"
                                    title="Delete">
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
                    <td colspan="5" class="text-center py-5">
                        <div class="text-muted">
                            <svg class="mb-3 opacity-50" width="48" height="48" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <p class="mb-0 fw-medium">No alerts found</p>
                            <p class="small text-muted">Try adjusting your search or filters</p>
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

        </div>
        @if(method_exists($alerts, 'hasPages') && $alerts->hasPages())
        <div class="card-footer bg-white border-top">
            {{ $alerts->links() }}
        </div>
        @endif
    </div>

    <!-- Alert Detail Modal -->
    @if($showDetailModal && $selectedAlert)
    <div class="modal-backdrop-right" wire:click="closeDetailModal"></div>
    <div class="modal-right-slide show">
        <div class="modal-header">
            <div>
                <h5 class="modal-title">Alert Details</h5>
                <p class="modal-subtitle mb-0">View alert information and details</p>
            </div>
            <button type="button" class="btn-close" wire:click="closeDetailModal"></button>
        </div>
        <div class="modal-body">
            <div class="form-group mb-4" >
                <label class="form-label">Title</label>
                <p class="form-control-plaintext">{{ $selectedAlert->title }}</p>
            </div>
            <div class="form-group mb-4" >
                <label class="form-label">Message</label>
                <p class="form-control-plaintext">{{ $selectedAlert->message }}</p>
            </div>
            <div class="form-group mb-4" >
                <label class="form-label">Priority</label>
                <div>
                    <span class="badge bg-{{ $selectedAlert->priority === 'high' ? 'danger' : ($selectedAlert->priority === 'medium' ? 'warning' : 'secondary') }} bg-opacity-10 text-{{ $selectedAlert->priority === 'high' ? 'danger' : ($selectedAlert->priority === 'medium' ? 'warning' : 'secondary') }} border border-{{ $selectedAlert->priority === 'high' ? 'danger' : ($selectedAlert->priority === 'medium' ? 'warning' : 'secondary') }} border-opacity-25">
                        {{ ucfirst($selectedAlert->priority) }}
                    </span>
                </div>
            </div>
            <div class="form-group mb-4" >
                <label class="form-label">Status</label>
                <div>
                    <span class="badge bg-{{ $selectedAlert->read_at ? 'success' : 'secondary' }} bg-opacity-10 text-{{ $selectedAlert->read_at ? 'success' : 'secondary' }} border border-{{ $selectedAlert->read_at ? 'success' : 'secondary' }} border-opacity-25">
                        {{ $selectedAlert->read_at ? 'Read' : 'Unread' }}
                    </span>
                </div>
            </div>
            <div class="form-group mb-4" >
                <label class="form-label">Created</label>
                <p class="form-control-plaintext">{{ $selectedAlert->created_at->format('M j, Y g:i A') }}</p>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-light" wire:click="closeDetailModal">Close</button>
        </div>
    </div>
    @endif
</div>
