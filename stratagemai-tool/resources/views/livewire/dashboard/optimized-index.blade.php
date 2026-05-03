<div class="container-fluid p-4 py-3" x-data="dashboardOptimizer()">
    {{-- Loading Overlay --}}
    <div x-show="$wire.isLoading" class="position-fixed top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center" 
         style="background: rgba(255,255,255,0.8); z-index: 9999;">
        <div class="text-center">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2 text-muted">Optimizing dashboard data...</p>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h4 text-dark fw-bold mb-1">{{ __('admin.dashboard_overview') }}</h1>
            <p class="text-muted small mb-0">{{ __('admin.strategic_intelligence_competitive_analysis') }}</p>
        </div>
        <div class="d-flex gap-2 align-items-center">
            {{-- Date Range Picker --}}
            <div class="d-flex align-items-center border rounded p-2 bg-light">
                <label for="startDate" class="form-label mb-0 me-2 text-muted small">{{ __('admin.from') }}:</label>
                <input type="date" id="startDate" class="form-control form-control-sm border-0 bg-transparent"
                    wire:model.live="startDate" wire:change="applyDateFilter">

                <label for="endDate" class="form-label mb-0 mx-2 text-muted small">{{ __('admin.to') }}:</label>
                <input type="date" id="endDate" class="form-control form-control-sm border-0 bg-transparent"
                    wire:model.live="endDate" wire:change="applyDateFilter">
            </div>

            {{-- Service Filter (Super Admin Only) --}}
            @if(auth()->user()->isSuperAdmin())
            <div class="d-flex align-items-center border rounded p-2 bg-light">
                <label for="serviceFilter" class="form-label mb-0 me-2 text-muted small">{{ __('admin.service') }}:</label>
                <select id="serviceFilter" class="form-select form-select-sm border-0 bg-transparent"
                    wire:model.live="serviceId" wire:change="applyServiceFilter">
                    <option value="">{{ __('admin.all_services') }}</option>
                    @foreach($services as $service)
                    <option value="{{ $service->id }}">{{ $service->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            {{-- Refresh Button --}}
            <button wire:click="refreshData" class="btn btn-outline-primary d-flex align-items-center gap-2 px-3 py-2" type="button">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
                {{ __('admin.refresh') }}
            </button>

            {{-- Lazy Loading Toggle --}}
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="lazyLoadingToggle" wire:model.live="enableLazyLoading">
                <label class="form-check-label small text-muted" for="lazyLoadingToggle">
                    Lazy Load
                </label>
            </div>

            {{-- Alert Dropdown --}}
            @if(isset($stats['unread_alerts']) && $stats['unread_alerts'] > 0)
            <div class="position-relative">
                <button class="btn btn-danger d-flex align-items-center gap-2 px-3 py-2 fw-semibold" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2C13.1 2 14 2.9 14 4C14 5.1 13.1 6 12 6C10.9 6 10 5.1 10 4C10 2.9 10.9 2 12 2ZM21 19V20H3V19L5 17V11C5 7.9 7.03 5.17 10 4.29C10 4.19 10 4.1 10 4C10 2.9 10.9 2 12 2C13.1 2 14 2.9 14 4C14 4.1 14 4.19 14 4.29C16.97 5.17 19 7.9 19 11V17L21 19ZM12 22C13.1 22 14 21.1 14 20H10C10 21.1 10.9 22 12 22Z"></path>
                    </svg>
                    {{ $stats['unread_alerts'] }} Alert{{ $stats['unread_alerts'] > 1 ? 's' : '' }}
                    <span class="badge bg-white text-danger rounded-pill ms-1">{{ $stats['unread_alerts'] }}</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end p-0" style="min-width: 320px; max-height: 400px; overflow-y: auto;">
                    <div class="dropdown-header d-flex justify-content-between align-items-center p-2 border-bottom">
                        <span class="fw-bold">Recent Alerts</span>
                        <button wire:click="markAllAlertsAsRead" class="btn btn-sm btn-link text-decoration-none p-0">
                            Mark all as read
                        </button>
                    </div>
                    @if(count($unreadAlerts ?? []) > 0)
                    @foreach($unreadAlerts as $alert)
                    <div class="dropdown-item-text border-bottom">
                        <div class="d-flex justify-content-between align-items-start p-2">
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center mb-1">
                                    <div class="badge bg-{{ $alert['priority'] === 'high' ? 'danger' : ($alert['priority'] === 'medium' ? 'warning' : 'info') }} me-2">{{ ucfirst($alert['priority']) }}</div>
                                    <small class="text-muted">{{ $alert['created_at'] }}</small>
                                </div>
                                <h6 class="mb-1 fw-bold">{{ $alert['title'] }}</h6>
                                <p class="mb-0 text-muted small">{{ $alert['message'] }}</p>
                            </div>
                            <button wire:click="markAlertAsRead({{ $alert['id'] }})" class="btn btn-sm btn-outline-secondary ms-2">
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                    @endforeach
                    @else
                    <div class="dropdown-item-text text-center py-3">
                        <svg class="mb-2 opacity-50" width="32" height="32" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM4 17h5l-5 5v-5zM8 21l4-4 4 4M3 4h18M7 4v18M17 4v18"></path>
                        </svg>
                        <p class="mb-0 text-muted">No alerts</p>
                    </div>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- Stats Cards with Skeleton Loading --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-primary bg-opacity-10 p-2 rounded">
                                <svg class="text-primary" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">Keywords Monitored</div>
                            <div class="h4 mb-0 fw-bold" x-show="!$wire.isLoading">{{ $stats['keywords']['active'] ?? 0 }}</div>
                            <div class="h4 mb-0 fw-bold placeholder-glow" x-show="$wire.isLoading">
                                <span class="placeholder col-4"></span>
                            </div>
                            <small class="text-muted" x-show="!$wire.isLoading">of {{ $stats['keywords']['total'] ?? 0 }} total</small>
                            <small class="text-muted placeholder-glow" x-show="$wire.isLoading">
                                <span class="placeholder col-6"></span>
                            </small>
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">Competitors Tracked</div>
                            <div class="h4 mb-0 fw-bold" x-show="!$wire.isLoading">{{ $stats['competitors']['active'] ?? 0 }}</div>
                            <div class="h4 mb-0 fw-bold placeholder-glow" x-show="$wire.isLoading">
                                <span class="placeholder col-4"></span>
                            </div>
                            <small class="text-muted" x-show="!$wire.isLoading">of {{ $stats['competitors']['total'] ?? 0 }} total</small>
                            <small class="text-muted placeholder-glow" x-show="$wire.isLoading">
                                <span class="placeholder col-6"></span>
                            </small>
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
                            <div class="text-muted small">Captured Today</div>
                            <div class="h4 mb-0 fw-bold" x-show="!$wire.isLoading">{{ $stats['captured_today'] ?? 0 }}</div>
                            <div class="h4 mb-0 fw-bold placeholder-glow" x-show="$wire.isLoading">
                                <span class="placeholder col-4"></span>
                            </div>
                            <small class="text-muted" x-show="!$wire.isLoading">{{ $stats['captured_week'] ?? 0 }} this week</small>
                            <small class="text-muted placeholder-glow" x-show="$wire.isLoading">
                                <span class="placeholder col-6"></span>
                            </small>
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">Total Captures</div>
                            <div class="h4 mb-0 fw-bold" x-show="!$wire.isLoading">{{ $stats['total_captures'] ?? 0 }}</div>
                            <div class="h4 mb-0 fw-bold placeholder-glow" x-show="$wire.isLoading">
                                <span class="placeholder col-4"></span>
                            </div>
                            <small class="text-muted" x-show="!$wire.isLoading">in selected range</small>
                            <small class="text-muted placeholder-glow" x-show="$wire.isLoading">
                                <span class="placeholder col-6"></span>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Charts Section with Lazy Loading --}}
    <div class="card border-0 shadow-sm mb-4" x-data="{ activeTab: @entangle('activeTab').live, chartsLoaded: false }">
        <div class="card-header bg-white border-bottom">
            <h5 class="card-title mb-0">{{ __('admin.data_analytics_overview') }}</h5>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <ul class="nav nav-pills nav-fill" id="chartTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" :class="{ 'active': activeTab === 'trends' }"
                            @click="activeTab = 'trends'; loadChartsIfNeeded()"
                            id="trends-tab" data-bs-toggle="pill" data-bs-target="#trends"
                            type="button" role="tab" aria-controls="trends">
                            Capture Trends
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" :class="{ 'active': activeTab === 'sentiment' }"
                            @click="activeTab = 'sentiment'; loadChartsIfNeeded()"
                            id="sentiment-tab" data-bs-toggle="pill" data-bs-target="#sentiment"
                            type="button" role="tab" aria-controls="sentiment">
                            Sentiment Analysis
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" :class="{ 'active': activeTab === 'sources' }"
                            @click="activeTab = 'sources'; loadChartsIfNeeded()"
                            id="sources-tab" data-bs-toggle="pill" data-bs-target="#sources"
                            type="button" role="tab" aria-controls="sources">
                            Top Sources
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" :class="{ 'active': activeTab === 'keywords' }"
                            @click="activeTab = 'keywords'; loadChartsIfNeeded()"
                            id="keywords-tab" data-bs-toggle="pill" data-bs-target="#keywords"
                            type="button" role="tab" aria-controls="keywords">
                            Keywords
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" :class="{ 'active': activeTab === 'competitors' }"
                            @click="activeTab = 'competitors'; loadChartsIfNeeded()"
                            id="competitors-tab" data-bs-toggle="pill" data-bs-target="#competitors"
                            type="button" role="tab" aria-controls="competitors">
                            Competitors
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content" id="chartTabsContent">
                <div class="tab-pane fade" :class="{ 'show active': activeTab === 'trends' }" id="trends">
                    <div class="chart-container">
                        <canvas id="trendsChart"></canvas>
                    </div>
                </div>
                <div class="tab-pane fade" :class="{ 'show active': activeTab === 'sentiment' }" id="sentiment">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="chart-container">
                                <canvas id="sentimentChart"></canvas>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="sentiment-stats">
                                <div class="mb-3">
                                    <div class="d-flex align-items-center mb-1">
                                        <div class="sentiment-indicator bg-success me-2"></div>
                                        <span class="fw-medium">Positive</span>
                                    </div>
                                    <div class="h4 text-success mb-0" x-text="$wire.sentimentChart.positive || 0"></div>
                                </div>
                                <div class="mb-3">
                                    <div class="d-flex align-items-center mb-1">
                                        <div class="sentiment-indicator bg-secondary me-2"></div>
                                        <span class="fw-medium">Neutral</span>
                                    </div>
                                    <div class="h4 text-secondary mb-0" x-text="$wire.sentimentChart.neutral || 0"></div>
                                </div>
                                <div class="mb-3">
                                    <div class="d-flex align-items-center mb-1">
                                        <div class="sentiment-indicator bg-danger me-2"></div>
                                        <span class="fw-medium">Negative</span>
                                    </div>
                                    <div class="h4 text-danger mb-0" x-text="$wire.sentimentChart.negative || 0"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="tab-pane fade" :class="{ 'show active': activeTab === 'sources' }" id="sources">
                    <div class="chart-container">
                        <canvas id="sourcesChart"></canvas>
                    </div>
                </div>
                <div class="tab-pane fade" :class="{ 'show active': activeTab === 'keywords' }" id="keywords">
                    <div class="chart-container">
                        <canvas id="keywordsChart"></canvas>
                    </div>
                </div>
                <div class="tab-pane fade" :class="{ 'show active': activeTab === 'competitors' }" id="competitors">
                    <div class="chart-container">
                        <canvas id="competitorsChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Captures with Virtual Scrolling --}}
    <div class="row g-4 mb-4">
        <div class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header border-0 py-3" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <div class="d-flex justify-content-between align-items-center text-white">
                        <div>
                            <h5 class="card-title mb-0 fw-semibold">
                                <i class="bi bi-activity me-2"></i>Recent Captures
                            </h5>
                        </div>
                        <div class="d-flex gap-4 align-items-center">
                            <div class="text-center">
                                <div class="h6 mb-0">{{ count($recentCaptures ?? []) }}</div>
                                <small class="opacity-75">Total</small>
                            </div>
                            <a href="{{ route('captured-data') }}" class="btn btn-light btn-sm px-3 py-1">
                                View All <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="card-body p-0">
                    @if(isset($recentCaptures) && count($recentCaptures) > 0)
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr class="border-0">
                                    <th class="border-0 px-4 py-3 fw-semibold text-muted small">CONTENT</th>
                                    <th class="border-0 px-3 py-3 fw-semibold text-muted small text-center">SOURCE</th>
                                    <th class="border-0 px-3 py-3 fw-semibold text-muted small text-center">SENTIMENT</th>
                                    <th class="border-0 px-3 py-3 fw-semibold text-muted small text-center">TIME</th>
                                    <th class="border-0 px-3 py-3 fw-semibold text-muted small text-center">ACTION</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentCaptures as $index => $capture)
                                <tr class="border-0" style="border-left: 3px solid transparent; transition: all 0.2s ease;">
                                    <td class="border-0 px-4 py-3">
                                        <div class="d-flex align-items-center">
                                            <div class="me-3">
                                                @if($capture['sentiment'] === 'negative')
                                                <div class="bg-danger bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                    <i class="bi bi-exclamation-triangle text-danger"></i>
                                                </div>
                                                @elseif($capture['sentiment'] === 'positive')
                                                <div class="bg-success bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                    <i class="bi bi-check-circle text-success"></i>
                                                </div>
                                                @else
                                                <div class="bg-secondary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                    <i class="bi bi-file-text text-secondary"></i>
                                                </div>
                                                @endif
                                            </div>
                                            <div>
                                                <div class="fw-medium text-dark mb-1" style="max-width: 300px;">{{ $capture['summary'] }}</div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="badge bg-primary-subtle text-primary-emphasis small">{{ $capture['content_type'] }}</span>
                                                    @if($capture['related_entity'])
                                                    <span class="text-muted small">{{ $capture['related_entity'] }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="border-0 px-3 py-3 text-center">
                                        <div class="d-flex flex-column align-items-center">
                                            <i class="bi bi-globe2 text-primary mb-1"></i>
                                            <span class="small fw-medium">{{ $capture['source'] }}</span>
                                        </div>
                                    </td>
                                    <td class="border-0 px-3 py-3 text-center">
                                        @if($capture['sentiment'] === 'positive')
                                        <span class="badge bg-success-subtle text-success-emphasis">
                                            <i class="bi bi-arrow-up me-1"></i>Positive
                                        </span>
                                        @elseif($capture['sentiment'] === 'negative')
                                        <span class="badge bg-danger-subtle text-danger-emphasis">
                                            <i class="bi bi-arrow-down me-1"></i>Alert
                                        </span>
                                        @else
                                        <span class="badge bg-secondary-subtle text-secondary-emphasis">
                                            <i class="bi bi-dash me-1"></i>Neutral
                                        </span>
                                        @endif
                                    </td>
                                    <td class="border-0 px-3 py-3 text-center">
                                        <div class="text-muted small">{{ $capture['date_captured'] }}</div>
                                    </td>
                                    <td class="border-0 px-3 py-3 text-center">
                                        <div class="dropdown">
                                            <button class="btn btn-outline-secondary btn-sm rounded-pill px-2 py-1"
                                                type="button" data-bs-toggle="dropdown">
                                                <i class="bi bi-three-dots"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                                <li><a class="dropdown-item" href="{{ $capture['link_to_source'] }}" target="_blank">
                                                        <i class="bi bi-box-arrow-up-right me-2"></i>{{ __('admin.view_source') }}
                                                    </a></li>
                                                <li><a class="dropdown-item" href="#">
                                                        <i class="bi bi-bookmark me-2"></i>{{ __('admin.save') }}
                                                    </a></li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li><a class="dropdown-item" href="#">
                                                        <i class="bi bi-share me-2"></i>Share
                                                    </a></li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="text-center py-5">
                        <div class="mb-3">
                            <i class="bi bi-camera-video text-primary mb-3" style="font-size: 3rem; opacity: 0.5;"></i>
                        </div>
                        <h5 class="text-dark mb-2">No Captures Yet</h5>
                        <p class="text-muted mb-4">Start monitoring to collect data automatically</p>
                        <a href="/monitoring-setup" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-2"></i>{{ __('admin.add_targets') }}
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Sidebar --}}
        <div class="col-12 col-xl-4">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-light border-0 py-3">
                    <h6 class="card-title mb-0 fw-semibold">
                        <i class="bi bi-graph-up me-2 text-success"></i>Analytics
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row g-2 mb-4">
                        <div class="col-4">
                            <div class="text-center p-3 bg-success-subtle rounded">
                                <div class="h5 mb-