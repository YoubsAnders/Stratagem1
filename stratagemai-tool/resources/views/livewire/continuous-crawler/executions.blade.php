<div>
    <!-- Executions Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h5 class="mb-0">Execution History</h5>
            <p class="text-muted mb-0">Monitor and analyze crawler execution history</p>
        </div>
        <div class="d-flex gap-2">
            <button wire:click="refreshExecutions" class="btn btn-outline-primary" @if($isLoading) disabled @endif>
                <i class="fas fa-sync-alt @if($isLoading) fa-spin @endif"></i>
                Refresh
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm p-2">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <label for="statusFilter" class="form-label">Status</label>
                            <select wire:model.live="statusFilter" class="form-select" id="statusFilter">
                                <option value="all">All Statuses</option>
                                <option value="completed">Completed</option>
                                <option value="failed">Failed</option>
                                <option value="running">Running</option>
                                <option value="pending">Pending</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="dateFilter" class="form-label">Date Range</label>
                            <select wire:model.live="dateFilter" class="form-select" id="dateFilter">
                                <option value="all">All Time</option>
                                <option value="today">Today</option>
                                <option value="week">This Week</option>
                                <option value="month">This Month</option>
                                <option value="quarter">This Quarter</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="searchTerm" class="form-label">Search</label>
                            <input type="text" 
                                   wire:model.live.debounce.300ms="searchTerm" 
                                   class="form-control" 
                                   id="searchTerm"
                                   placeholder="Search by execution ID or target...">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <button wire:click="clearFilters" class="btn btn-outline-secondary w-100">
                                <i class="fas fa-times"></i>
                                Clear
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Error Message -->
    @if($errorMessage)
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            {{ $errorMessage }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Executions Table -->
    <div class="card border-0 shadow-sm p-3">
        <div class="card-header bg-white border-0">
            <h6 class="mb-0">
                <i class="fas fa-history me-2"></i>
                Executions
                @if($isLoading)
                    <span class="spinner-border spinner-border-sm ms-2" role="status"></span>
                @endif
            </h6>
        </div>
        <div class="card-body p-0">
            @if($isLoading && empty($executions))
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 text-muted">Loading executions...</p>
                </div>
            @elseif(empty($executions))
                <div class="text-center py-5">
                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No executions found</h5>
                    <p class="text-muted">No crawler executions match your current filters.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Execution ID</th>
                                <th>Status</th>
                                <th>Targets</th>
                                <th>Results</th>
                                <th>Duration</th>
                                <th>Started</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($executions as $execution)
                                <tr>
                                    <td>
                                        <code class="small">{{ Str::limit($execution->execution_id, 12) }}</code>
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $this->getStatusBadgeClass($execution->status) }}">
                                            {{ ucfirst($execution->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">{{ count($execution->targets ?? []) }}</span>
                                        targets
                                    </td>
                                    <td>
                                        <div class="small">
                                            <span class="text-success">{{ $execution->results['results_found'] ?? 0 }}</span> found,
                                            <span class="text-primary">{{ $execution->results['results_saved'] ?? 0 }}</span> saved
                                        </div>
                                    </td>
                                    <td>
                                        <span class="small">{{ $this->getDuration($execution->started_at, $execution->completed_at) }}</span>
                                    </td>
                                    <td>
                                        <div class="small">
                                            <div>{{ $this->getFormattedDate($execution->started_at) }}</div>
                                            <div class="text-muted">{{ $this->getRelativeDate($execution->started_at) }}</div>
                                        </div>
                                    </td>
                                    <td>
                                        <button wire:click="viewExecution('{{ $execution->id }}')" 
                                                class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i>
                                            View
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
