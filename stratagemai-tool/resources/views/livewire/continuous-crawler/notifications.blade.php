<div>
    <!-- Notifications Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h5 class="mb-0">Notifications</h5>
            <p class="text-muted mb-0">Monitor service alerts and system notifications</p>
        </div>
        <div class="d-flex gap-2">
            @if($unreadCount > 0)
                <button wire:click="markAllAsRead" class="btn btn-outline-success btn-sm d-flex align-items-center gap-1">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Mark All Read
                </button>
            @endif
            <button wire:click="refreshNotifications" class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1" @if($isLoading) disabled @endif>
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" @if($isLoading) class="animate-spin" @endif>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
                <span @if($isLoading) wire:loading.remove @endif>Refresh</span>
                <span wire:loading>Refreshing...</span>
            </button>
        </div>
    </div>

    <!-- Unread Count Alert -->
    @if($unreadCount > 0)
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <i class="fas fa-bell me-2"></i>
            You have <strong>{{ $unreadCount }}</strong> unread notifications.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm p-3">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <label for="typeFilter" class="form-label">Type</label>
                            <select wire:model.live="typeFilter" class="form-select" id="typeFilter">
                                <option value="all">All Types</option>
                                <option value="service_failure">Service Failure</option>
                                <option value="execution_failure">Execution Failure</option>
                                <option value="resource_warning">Resource Warning</option>
                                <option value="configuration_change">Configuration Change</option>
                                <option value="success">Success</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="statusFilter" class="form-label">Status</label>
                            <select wire:model.live="statusFilter" class="form-select" id="statusFilter">
                                <option value="all">All Statuses</option>
                                <option value="unread">Unread</option>
                                <option value="read">Read</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="dateFilter" class="form-label">Date Range</label>
                            <select wire:model.live="dateFilter" class="form-select" id="dateFilter">
                                <option value="all">All Time</option>
                                <option value="today">Today</option>
                                <option value="week">This Week</option>
                                <option value="month">This Month</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <button wire:click="clearFilters" class="btn btn-outline-secondary btn-sm w-100 d-flex align-items-center justify-content-center gap-1">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                                Clear Filters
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

    <!-- Notifications List -->
    <div class="card border-0 shadow-sm p-2">
        <div class="card-header bg-white border-0">
            <h6 class="mb-0">
                <i class="fas fa-bell me-2"></i>
                Notifications
                @if($isLoading)
                    <span class="spinner-border spinner-border-sm ms-2" role="status"></span>
                @endif
            </h6>
        </div>
        <div class="card-body p-0">
            @if($isLoading && empty($notifications))
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 text-muted">Loading notifications...</p>
                </div>
            @elseif(empty($notifications))
                <div class="text-center py-5">
                    <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No notifications found</h5>
                    <p class="text-muted">No notifications match your current filters.</p>
                </div>
            @else
                <div class="list-group list-group-flush">
                    @foreach($notifications as $notification)
                        <div class="list-group-item {{ !$notification->is_read ? 'bg-light' : '' }}">
                            <div class="d-flex align-items-start">
                                <div class="me-3">
                                    <div class="bg-{{ $this->getTypeBadgeClass($notification->type) }} rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                        <i class="{{ $this->getTypeIcon($notification->type) }} text-white"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1 {{ !$notification->is_read ? 'fw-bold' : '' }}">
                                                {{ $notification->title }}
                                                @if(!$notification->is_read)
                                                    <span class="badge bg-primary ms-2">New</span>
                                                @endif
                                            </h6>
                                            <p class="mb-1 text-muted">{{ $notification->message }}</p>
                                            <div class="d-flex align-items-center gap-3">
                                                <small class="text-muted">
                                                    <i class="fas fa-clock me-1"></i>
                                                    {{ $this->getRelativeDate($notification->created_at) }}
                                                </small>
                                                <span class="badge bg-{{ $this->getTypeBadgeClass($notification->type) }}">
                                                    {{ ucfirst(str_replace('_', ' ', $notification->type)) }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="d-flex gap-1">
                                            @if(!$notification->is_read)
                                                <button wire:click="markAsRead('{{ $notification->id }}')" 
                                                        class="btn btn-link p-0 text-success" 
                                                        title="Mark as read">
                                                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                    </svg>
                                                </button>
                                            @endif
                                            <button wire:click="viewNotification('{{ $notification->id }}')" 
                                                    class="btn btn-link p-0 text-primary" 
                                                    title="View details">
                                                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                </svg>
                                            </button>
                                            <button wire:click.prevent="closeDetails(); $dispatch('showConfirmation', {
                                                        title: 'Delete Notification',
                                                        message: 'Are you sure you want to delete this notification? This action cannot be undone.',
                                                        confirmText: 'Delete',
                                                        confirmClass: 'btn-danger',
                                                        cancelText: 'Cancel',
                                                        cancelClass: 'btn-light text-dark',
                                                        iconClass: 'text-danger icon-xs',
                                                        iconPath: 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                                                        action: 'deleteNotification',
                                                        parameters: ['{{ $notification->id }}']
                                                    })"
                                                    class="btn btn-link p-0 text-danger" 
                                                    title="Delete">
                                                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- Notification Details Modal -->
    @if($showDetails && $selectedNotification)
    <div class="modal-backdrop-right" wire:click="closeDetails"></div>
    <div class="modal-right-slide show" style="max-width: 600px; width: 100%;">
        <div class="modal-header">
            <div>
                <h5 class="modal-title">{{ $selectedNotification->title }}</h5>
                <p class="modal-subtitle mb-0">
                    <span class="badge bg-{{ $this->getTypeBadgeClass($selectedNotification->type) }} me-2">
                        {{ ucfirst(str_replace('_', ' ', $selectedNotification->type)) }}
                    </span>
                    @if(!$selectedNotification->is_read)
                        <span class="badge bg-primary">New</span>
                    @endif
                </p>
            </div>
            <button type="button" class="btn-close" wire:click="closeDetails">
                <svg xmlns="http://www.w3.org/2000/svg" class="text-white" width="34" height="34" fill="currentColor" viewBox="0 0 34 34">
                    <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z" />
                </svg>
            </button>
        </div>
        <div class="modal-body">
            <!-- Message Content -->
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Message</h6>
            <div class="mb-4">
                <p class="mb-0">{{ $selectedNotification->message }}</p>
            </div>
            
            @if($selectedNotification->metadata)
            <!-- Additional Details -->
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 mt-4">Additional Details</h6>
            <div class="mb-4">
                <div class="bg-light p-3 rounded">
                    <pre class="mb-0" style="white-space: pre-wrap; font-size: 14px;">{{ json_encode($selectedNotification->metadata, JSON_PRETTY_PRINT) }}</pre>
                </div>
            </div>
            @endif
            
            <!-- Notification Information -->
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 mt-4">Notification Information</h6>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-{{ $this->getTypeBadgeClass($selectedNotification->type) }} bg-opacity-10 p-2 rounded">
                                <svg class="text-{{ $this->getTypeBadgeClass($selectedNotification->type) }}" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">Type</div>
                            <div class="fw-bold">{{ ucfirst(str_replace('_', ' ', $selectedNotification->type)) }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-{{ $selectedNotification->is_read ? 'success' : 'warning' }} bg-opacity-10 p-2 rounded">
                                <svg class="text-{{ $selectedNotification->is_read ? 'success' : 'warning' }}" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">Status</div>
                            <div class="fw-bold">{{ $selectedNotification->is_read ? 'Read' : 'Unread' }}</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Timestamps -->
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 mt-4">Timestamps</h6>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-info bg-opacity-10 p-2 rounded">
                                <svg class="text-info" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">Created</div>
                            <div class="fw-bold">{{ $this->getFormattedDate($selectedNotification->created_at) }}</div>
                        </div>
                    </div>
                </div>
                @if($selectedNotification->read_at)
                <div class="col-md-6">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-success bg-opacity-10 p-2 rounded">
                                <svg class="text-success" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">Read At</div>
                            <div class="fw-bold">{{ $this->getFormattedDate($selectedNotification->read_at) }}</div>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-light mx-3" wire:click="closeDetails">Close</button>
            @if(!$selectedNotification->is_read)
            <button type="button" class="btn btn-primary px-4" wire:click="markAsRead('{{ $selectedNotification->id }}')">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="me-1">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                Mark as Read
            </button>
            @endif
        </div>
    </div>
    @endif

    <!-- Confirmation Modal -->
    <livewire:shared.confirmation-modal />
</div>
