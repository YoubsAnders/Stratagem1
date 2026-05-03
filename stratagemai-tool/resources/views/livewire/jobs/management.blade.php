<div class="container-fluid p-4 py-3" @if($autoRefresh) wire:poll.5s="refresh" @endif>
    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h4 text-dark fw-bold mb-1">Crawl Jobs Management</h1>
            <p class="text-muted small mb-0">Monitor and manage all crawl jobs</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1" wire:click="refresh" wire:loading.attr="disabled">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" wire:loading.class="animate-spin">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
                <span wire:loading.remove>Refresh</span>
                <span wire:loading>Refreshing...</span>
            </button>

        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-lg-2">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-primary bg-opacity-10 p-2 rounded">
                                <svg class="text-primary" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">Total Jobs</div>
                            <div class="h4 mb-0 fw-bold">{{ $jobStats['total'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-2">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-primary bg-opacity-10 p-2 rounded">
                                <svg class="text-primary" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">Running</div>
                            <div class="h4 mb-0 fw-bold text-primary">{{ $jobStats['running'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-2">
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
                            <div class="text-muted small">Completed</div>
                            <div class="h4 mb-0 fw-bold text-success">{{ $jobStats['completed'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-2">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-danger bg-opacity-10 p-2 rounded">
                                <svg class="text-danger" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">Failed</div>
                            <div class="h4 mb-0 fw-bold text-danger">{{ $jobStats['failed'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-2">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-info bg-opacity-10 p-2 rounded">
                                <svg class="text-info" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 10h6v4H9z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">Stopped</div>
                            <div class="h4 mb-0 fw-bold text-info">{{ $jobStats['stopped'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-2">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-secondary bg-opacity-10 p-2 rounded">
                                <svg class="text-secondary" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">Cancelled</div>
                            <div class="h4 mb-0 fw-bold text-secondary">{{ $jobStats['cancelled'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-medium">Search Jobs</label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                        </span>
                        <input type="text" class="form-control" wire:model.live.debounce.300ms="search"
                            placeholder="Search by job ID, status, keywords, or competitors...">
                    </div>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-medium">Status Filter</label>
                    <select class="form-select" wire:model.live="statusFilter">
                        <option value="">All Statuses</option>
                        <option value="pending">Pending</option>
                        <option value="running">Running</option>
                        <option value="completed">Completed</option>
                        <option value="failed">Failed</option>
                        <option value="stopped">Stopped</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-medium">Sort By</label>
                    <select class="form-select" wire:model.live="sortBy">
                        <option value="created_at">Created Date</option>
                        <option value="status">Status</option>
                        <option value="progress">Progress</option>
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label small fw-medium">Per Page</label>
                    <select class="form-select" wire:model.live="perPage">
                        <option value="5">5</option>
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>

            </div>
        </div>
    </div>

    <!-- Jobs Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom">
            <div class="d-flex justify-content-between align-items-center py-2">
                <div>
                    <h5 class="card-title mb-0">Crawl Jobs</h5>

                </div>
                <div>
                    <h6 class="text-muted d-flex justify-content-end">{{ $jobs->count() }} jobs found</h6>
                    <small class="text-muted">
                        <i class="fas fa-eye text-primary"></i> View Results |
                        <i class="fas fa-redo text-success"></i> Rerun |
                        <i class="fas fa-stop text-warning"></i> Stop |
                        <i class="fas fa-times text-secondary"></i> Cancel |
                        <i class="fas fa-trash text-danger"></i> Delete
                    </small>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">Job ID</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">Status</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">Keywords</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">Competitors</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">Progress</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">Duration</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">Created</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($jobs as $job)
                        <tr class="border-bottom border-opacity-25">
                            <td class="px-4 py-3">
                                <div class="fw-medium text-dark">{{ $this->formatJobId($job['job_id']) }}</div>
                                <small class="text-muted">{{ $job['job_id'] }}</small>
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge bg-{{ $this->getStatusColor($job['status']) }} bg-opacity-10 text-{{ $this->getStatusColor($job['status']) }} border border-{{ $this->getStatusColor($job['status']) }} border-opacity-25">
                                    {{ ucfirst($job['status']) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-dark">{{ $this->formatKeywords($job['keywords'] ?? []) }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-dark">{{ $this->formatCompetitors($job['competitors'] ?? []) }}</div>
                            </td>
                            <td class="px-4 py-3">
                                @if($job['status'] === 'running' || $job['status'] === 'completed')
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height: 6px;">
                                        <div class="progress-bar @if($job['status'] === 'completed') bg-success @elseif($job['status'] === 'running') bg-primary @else bg-warning @endif"
                                            style="width: {{ $job['progress']['percentage'] ?? 0 }}%"></div>
                                    </div>
                                    <small class="text-muted">{{ $job['progress']['percentage'] ?? 0 }}%</small>
                                </div>
                                @else
                                <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-dark">{{ $this->formatDuration($job['started_at'] ?? null, $job['completed_at'] ?? null) }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-dark">{{ \Carbon\Carbon::parse($job['created_at'])->format('M j, Y H:i') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="d-flex gap-1">
                                    <!-- View Results Button -->
                                    <button class="btn btn-link p-0 {{ $job['status'] === 'completed' ? 'text-primary' : 'text-muted' }}"
                                        wire:click="viewJob('{{ $job['job_id'] }}')"
                                        {{ $job['status'] !== 'completed' ? 'disabled' : '' }}
                                        title="{{ $job['status'] === 'completed' ? 'View Results' : 'Results available only for completed jobs' }}">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </button>

                                    <!-- Rerun Button (for failed, stopped, completed jobs) -->
                                    @if(in_array($job['status'], ['failed', 'stopped', 'completed']))
                                    <button class="btn btn-link p-0 text-success"
                                        wire:click="rerunJob('{{ $job['job_id'] }}')"
                                        title="Rerun Job">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                        </svg>
                                    </button>
                                    @endif

                                    <!-- Stop Button (for running jobs) -->
                                    @if($job['status'] === 'running')
                                    <button class="btn btn-link p-0 text-warning"
                                        wire:click="stopJob('{{ $job['job_id'] }}')"
                                        title="Stop Job">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 10h6v4H9z"></path>
                                        </svg>
                                    </button>
                                    @endif

                                    <!-- Cancel Button (for pending jobs) -->
                                    @if($job['status'] === 'pending')
                                    <button class="btn btn-link p-0 text-secondary"
                                        wire:click="cancelJob('{{ $job['job_id'] }}')"
                                        title="Cancel Job">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                    </button>
                                    @endif

                                    <!-- Delete Button (for completed, failed, stopped, cancelled jobs) -->
                                    @if(in_array($job['status'], ['completed', 'failed', 'stopped', 'cancelled']))
                                    <button class="btn btn-link p-0 text-danger"
                                        wire:click.prevent="$dispatch('showConfirmation', {
                                                title: 'Delete Crawl Job',
                                                message: 'Are you sure you want to delete this crawl job? This action cannot be undone.',
                                                confirmText: 'Delete',
                                                confirmClass: 'btn-danger',
                                                cancelText: 'Cancel',
                                                cancelClass: 'btn-light text-dark',
                                                iconClass: 'text-danger icon-xs',
                                                iconPath: 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                                                action: 'delete',
                                                parameters: ['{{ $job['job_id'] }}']
                                            })"
                                        title="Delete Job">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="px-4 py-5 text-center text-muted">
                                <div class="d-flex flex-column align-items-center">
                                    <svg width="48" height="48" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="mb-3">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                    </svg>
                                    <h6 class="mb-2">No jobs found</h6>
                                    <p class="mb-0">No crawl jobs match your current filters.</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination -->
        @if($jobs->hasPages())
        <div class="card-footer bg-white border-top">
            <div class="d-flex justify-content-between align-items-center">
                <div class="text-muted small">
                    Showing {{ $jobs->firstItem() ?? 0 }} to {{ $jobs->lastItem() ?? 0 }} of {{ $jobs->total() }} results
                </div>
                <div>
                    {{ $jobs->links() }}
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- Crawl Results Modal -->
    @if($showResultsModal)
    <div class="modal-backdrop-right" wire:click="closeResultsModal"></div>
    <div class="modal-right-slide show" style="max-width: 900px; width: 100%;">
        <div class="modal-header">
            <div>
                <h5 class="modal-title">Crawl Results</h5>
                <p class="modal-subtitle mb-0">Job ID: <span class="font-monospace ">{{ $selectedJobId }}</span></p>
            </div>
            <button type="button" class="btn-close" wire:click="closeResultsModal">
                <svg xmlns="http://www.w3.org/2000/svg" class="text-white" width="34" height="34" fill="currentColor" viewBox="0 0 34 34">
                    <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z" />
                </svg>
            </button>
        </div>
                
        <div class="modal-body">
            @if($isLoadingJobData)
                <div class="d-flex justify-content-center align-items-center py-5">
                    <div class="text-center">
                        <div class="spinner-border text-primary mb-3" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <h6 class="text-muted mb-2">Loading job data...</h6>
                        <p class="text-muted small mb-0">Please wait while we fetch the latest results</p>
                    </div>
                </div>
            @else
                <!-- Job Overview -->
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Job Overview</h6>
                <div class="row g-3 mb-4">
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <div class="bg-primary bg-opacity-10 p-2 rounded">
                                    <svg class="text-primary" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div>
                                <div class="text-muted small">Total Keywords</div>
                                <div class="h4 mb-0 fw-bold text-primary">{{ $selectedJobData['total_keywords'] ?? 0 }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <div class="bg-purple bg-opacity-10 p-2 rounded">
                                    <svg class="text-purple" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                    </svg>
                                </div>
                            </div>
                            <div>
                                <div class="text-muted small">Total Competitors</div>
                                <div class="h4 mb-0 fw-bold text-purple">{{ $selectedJobData['total_competitors'] ?? 0 }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <div class="bg-success bg-opacity-10 p-2 rounded">
                                    <svg class="text-success" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div>
                                <div class="text-muted small">Articles Found</div>
                                <div class="h4 mb-0 fw-bold text-success">{{ $this->getFilteredStats()['total_captured'] }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <div class="bg-info bg-opacity-10 p-2 rounded">
                                    <svg class="text-info" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div>
                                <div class="text-muted small">Results Saved</div>
                                <div class="h4 mb-0 fw-bold text-info">{{ $this->getFilteredStats()['total_captured'] }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Processing Summary -->
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 mt-5">Processing Summary</h6>
                <div class="row g-3 mb-4">
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="card border-0 bg-light">
                            <div class="card-body text-center">
                                <div class="bg-primary bg-opacity-10 p-3 rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                                    <svg class="text-primary" width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                    </svg>
                                </div>
                                <div class="h3 fw-bold text-primary mb-1">{{ $selectedJobData['keywords_processed'] ?? 0 }}</div>
                                <div class="text-muted small mb-1">Keywords Processed</div>
                                <div class="text-muted small">{{ $selectedJobData['keywords_failed'] ?? 0 }} failed</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="card border-0 bg-light">
                            <div class="card-body text-center">
                                <div class="bg-purple bg-opacity-10 p-3 rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                                    <svg class="text-purple" width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                    </svg>
                                </div>
                                <div class="h3 fw-bold text-purple mb-1">{{ $selectedJobData['competitors_processed'] ?? 0 }}</div>
                                <div class="text-muted small mb-1">Competitors Processed</div>
                                <div class="text-muted small">{{ $selectedJobData['competitors_failed'] ?? 0 }} failed</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="card border-0 bg-light">
                            <div class="card-body text-center">
                                <div class="bg-success bg-opacity-10 p-3 rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                                    <svg class="text-success" width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path>
                                    </svg>
                                </div>
                                <div class="h3 fw-bold text-success mb-1">{{ $selectedJobData['articles_found'] ?? 0 }}</div>
                                <div class="text-muted small mb-1">Articles Found</div>
                                <div class="text-muted small">From all sources</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="card border-0 bg-light">
                            <div class="card-body text-center">
                                <div class="bg-info bg-opacity-10 p-3 rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                                    <svg class="text-info" width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                                <div class="h3 fw-bold text-info mb-1">{{ $selectedJobData['results_saved'] ?? 0 }}</div>
                                <div class="text-muted small mb-1">Results Saved</div>
                                <div class="text-muted small">To database</div>
                            </div>
                        </div>
                    </div>
                </div>
                    @endif
                </div>
                
        <div class="modal-footer">
            <button type="button" class="btn btn-light mx-3" wire:click="closeResultsModal">Close</button>
            <div class="d-flex gap-2">
                @if(!$isLoadingJobData && !empty($selectedJobData))
                <a href="{{ $this->getCapturedDataUrl() }}" class="btn btn-primary px-4">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="me-1">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    View Captured Data
                </a>
                @endif
            </div>
        </div>
    </div>
    @endif