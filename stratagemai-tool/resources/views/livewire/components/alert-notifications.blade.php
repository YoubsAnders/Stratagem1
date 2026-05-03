<div>
    @if($unreadCount > 0)
        <div class="position-relative">
            <button class="btn btn-link p-1 text-decoration-none position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24" class="text-muted">
                    <path d="M12 2C13.1 2 14 2.9 14 4C14 5.1 13.1 6 12 6C10.9 6 10 5.1 10 4C10 2.9 10.9 2 12 2ZM21 19V20H3V19L5 17V11C5 7.9 7.03 5.17 10 4.29C10 4.19 10 4.1 10 4C10 2.9 10.9 2 12 2C13.1 2 14 2.9 14 4C14 4.1 14 4.19 14 4.29C16.97 5.17 19 7.9 19 11V17L21 19ZM12 22C13.1 22 14 21.1 14 20H10C10 21.1 10.9 22 12 22Z"></path>
                </svg>
                @if($unreadCount > 0)
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                        {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                        <span class="visually-hidden">unread alerts</span>
                    </span>
                @endif
            </button>
            
            <div class="dropdown-menu dropdown-menu-end p-0 shadow" style="min-width: 320px; max-height: 400px; overflow-y: auto;">
                <div class="dropdown-header d-flex justify-content-between align-items-center p-3 border-bottom">
                    <span class="fw-bold">Alerts</span>
                    @if($unreadCount > 0)
                        <button wire:click="markAllAlertsAsRead" class="btn btn-sm btn-link text-decoration-none p-0 text-primary">
                            Mark all as read
                        </button>
                    @endif
                </div>
                
                @if(count($unreadAlerts) > 0)
                    @foreach($unreadAlerts as $alert)
                    <div class="dropdown-item-text border-bottom p-0">
                        <div class="d-flex justify-content-between align-items-start p-3">
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center mb-1">
                                    <span class="badge bg-{{ $alert['priority'] === 'high' ? 'danger' : ($alert['priority'] === 'medium' ? 'warning' : 'info') }} me-2">
                                        {{ ucfirst($alert['priority']) }}
                                    </span>
                                    <small class="text-muted">{{ $alert['created_at'] }}</small>
                                </div>
                                <h6 class="mb-1 fw-bold lh-sm">{{ $alert['title'] }}</h6>
                                <p class="mb-0 text-muted small">{{ Str::limit($alert['message'], 80) }}</p>
                            </div>
                            <button wire:click="markAlertAsRead({{ $alert['id'] }})" class="btn btn-sm btn-link p-1 ms-2 text-muted">
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                    @endforeach
                    
                    @if($unreadCount > count($unreadAlerts))
                    <div class="dropdown-item-text text-center py-2 text-muted border-top">
                        <small>{{ $unreadCount - count($unreadAlerts) }} more alert{{ ($unreadCount - count($unreadAlerts)) > 1 ? 's' : '' }}</small>
                    </div>
                    @endif
                @else
                    <div class="dropdown-item-text text-center py-4">
                        <svg class="mb-2 opacity-50" width="32" height="32" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2C13.1 2 14 2.9 14 4C14 5.1 13.1 6 12 6C10.9 6 10 5.1 10 4C10 2.9 10.9 2 12 2ZM21 19V20H3V19L5 17V11C5 7.9 7.03 5.17 10 4.29C10 4.19 10 4.1 10 4C10 2.9 10.9 2 12 2C13.1 2 14 2.9 14 4C14 4.1 14 4.19 14 4.29C16.97 5.17 19 7.9 19 11V17L21 19ZM12 22C13.1 22 14 21.1 14 20H10C10 21.1 10.9 22 12 22Z"></path>
                        </svg>
                        <p class="mb-0 text-muted">No new alerts</p>
                    </div>
                @endif
            </div>
        </div>
    @else
        <button class="btn btn-link p-1 text-decoration-none" type="button" disabled>
            <svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24" class="text-muted opacity-50">
                <path d="M12 2C13.1 2 14 2.9 14 4C14 5.1 13.1 6 12 6C10.9 6 10 5.1 10 4C10 2.9 10.9 2 12 2ZM21 19V20H3V19L5 17V11C5 7.9 7.03 5.17 10 4.29C10 4.19 10 4.1 10 4C10 2.9 10.9 2 12 2C13.1 2 14 2.9 14 4C14 4.1 14 4.19 14 4.29C16.97 5.17 19 7.9 19 11V17L21 19ZM12 22C13.1 22 14 21.1 14 20H10C10 21.1 10.9 22 12 22Z"></path>
            </svg>
        </button>
    @endif
</div>
