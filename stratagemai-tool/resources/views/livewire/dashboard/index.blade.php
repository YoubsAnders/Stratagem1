<div class="container-fluid p-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h4 text-dark fw-bold mb-1">{{ __('dashboard.overview') }}</h1>
            <p class="text-muted small mb-0">{{ __('dashboard.strategic_intelligence') }}</p>
        </div>
        <div class="d-flex gap-2 align-items-center">
            {{-- Date Range Picker --}}
            <div class="d-flex align-items-center border rounded p-2 bg-light">
                <label for="startDate" class="form-label mb-0 me-2 text-muted small">{{ __('dashboard.from_date') }}</label>
                <input type="date" id="startDate" class="form-control form-control-sm border-0 bg-transparent"
                    wire:model.live="startDate" wire:change="applyDateFilter">

                <label for="endDate" class="form-label mb-0 mx-2 text-muted small">{{ __('dashboard.to_date') }}</label>
                <input type="date" id="endDate" class="form-control form-control-sm border-0 bg-transparent"
                    wire:model.live="endDate" wire:change="applyDateFilter">
            </div>

            {{-- Service Filter (Super Admin Only) --}}
            @if(auth()->user()->isSuperAdmin())
            <div class="d-flex align-items-center border rounded p-2 bg-light">
                <label for="serviceFilter" class="form-label mb-0 me-2 text-muted small">{{ __('dashboard.service_filter') }}</label>
                <select id="serviceFilter" class="form-select form-select-sm border-0 bg-transparent"
                    wire:model.live="selectedService" wire:change="applyServiceFilter">
                    <option value="">{{ __('dashboard.all_services') }}</option>
                    @foreach($services as $service)
                    <option value="{{ $service->id }}">{{ $service->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
        </div>
    </div>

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
                            <div class="text-muted small">{{ __('dashboard.keywords_monitored') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $stats['keywords']['active'] ?? 0 }}</div>
                            <small class="text-muted">{{ __('dashboard.of_total', ['total' => $stats['keywords']['total'] ?? 0]) }}</small>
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
                            <div class="text-muted small">{{ __('dashboard.competitors_tracked') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $stats['competitors']['active'] ?? 0 }}</div>
                            <small class="text-muted">{{ __('dashboard.of_total', ['total' => $stats['competitors']['total'] ?? 0]) }}</small>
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
                            <div class="text-muted small">{{ __('dashboard.captured_filtered') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $stats['captured_today'] ?? 0 }}</div>
                            <small class="text-muted">{{ __('dashboard.this_week_filtered', ['count' => $stats['captured_week'] ?? 0]) }}</small>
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
                            <div class="text-muted small">{{ __('dashboard.monthly_total_filtered') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $stats['captured_month'] ?? 0 }}</div>
                            <small class="text-muted">{{ __('dashboard.items_captured') }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- Data Analytics Overview Container --}}
    <div class="card border-0 shadow-sm mb-4"
        x-data="{ activeTab: @entangle('activeTab').live }"
        x-init="
        const activateTab = (tabId) => {
            setTimeout(() => {
                let selector = `#chartTabs button[data-bs-target='#${tabId}']`;
                let triggerEl = document.querySelector(selector);
                if (triggerEl) {
                    bootstrap.Tab.getOrCreateInstance(triggerEl).show();
                }
            }, 100);
        };

        // Activate initial tab
        $nextTick(() => activateTab(activeTab));

        // Listen to tab change events (Bootstrap)
        document.getElementById('chartTabs').addEventListener('shown.bs.tab', (event) => {
            let newActiveTabId = event.target.getAttribute('data-bs-target').substring(1);
            if (activeTab !== newActiveTabId) {
                activeTab = newActiveTabId; // Updates Alpine & Livewire
            }
        });

        // Listen for Livewire events to change tab
        Livewire.on('tabChangedFromBackend', (data) => {
            if (data[0] && data[0].activeTab) {
                activeTab = data[0].activeTab;
                activateTab(activeTab);
            }
        });
    ">
        <div class="card-header bg-white border-bottom">
            <h5 class="card-title mb-0">{{ __('dashboard.data_analytics_overview') }}</h5>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <ul class="nav nav-pills nav-fill" id="chartTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" :class="{ 'active': activeTab === 'trends' }"
                            id="trends-tab" data-bs-toggle="pill" data-bs-target="#trends"
                            type="button" role="tab" aria-controls="trends" aria-selected="true">
                            {{ __('dashboard.capture_trends') }}
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" :class="{ 'active': activeTab === 'sentiment' }"
                            id="sentiment-tab" data-bs-toggle="pill" data-bs-target="#sentiment"
                            type="button" role="tab" aria-controls="sentiment" aria-selected="false">
                            {{ __('dashboard.sentiment_analysis') }}
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" :class="{ 'active': activeTab === 'sources' }"
                            id="sources-tab" data-bs-toggle="pill" data-bs-target="#sources"
                            type="button" role="tab" aria-controls="sources" aria-selected="false">
                            {{ __('dashboard.top_sources') }}
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" :class="{ 'active': activeTab === 'keywords' }"
                            id="keywords-tab" data-bs-toggle="pill" data-bs-target="#keywords"
                            type="button" role="tab" aria-controls="keywords" aria-selected="false">
                            {{ __('dashboard.keywords') }}
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" :class="{ 'active': activeTab === 'competitors' }"
                            id="competitors-tab" data-bs-toggle="pill" data-bs-target="#competitors"
                            type="button" role="tab" aria-controls="competitors" aria-selected="false">
                            {{ __('dashboard.competitors') }}
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content" id="chartTabsContent">
                <div class="tab-pane fade" :class="{ 'show active': activeTab === 'trends' }" id="trends"
                    role="tabpanel" aria-labelledby="trends-tab">
                    @livewire('dashboard.widgets.trends-chart', ['startDate' => $startDate, 'endDate' => $endDate, 'serviceId' => $serviceId])
                </div>
                <div class="tab-pane fade" :class="{ 'show active': activeTab === 'sentiment' }" id="sentiment"
                    role="tabpanel" aria-labelledby="sentiment-tab">
                    @livewire('dashboard.widgets.sentiment-chart', ['startDate' => $startDate, 'endDate' => $endDate, 'serviceId' => $serviceId])
                </div>
                <div class="tab-pane fade" :class="{ 'show active': activeTab === 'sources' }" id="sources"
                    role="tabpanel" aria-labelledby="sources-tab">
                    @livewire('dashboard.widgets.sources-chart', ['startDate' => $startDate, 'endDate' => $endDate, 'serviceId' => $serviceId])
                </div>
                <div class="tab-pane fade" :class="{ 'show active': activeTab === 'keywords' }" id="keywords"
                    role="tabpanel" aria-labelledby="keywords-tab">
                    @livewire('dashboard.widgets.keywords-chart', ['startDate' => $startDate, 'endDate' => $endDate, 'serviceId' => $serviceId])
                </div>
                <div class="tab-pane fade" :class="{ 'show active': activeTab === 'competitors' }" id="competitors"
                    role="tabpanel" aria-labelledby="competitors-tab">
                    @livewire('dashboard.widgets.competitors-chart', ['startDate' => $startDate, 'endDate' => $endDate, 'serviceId' => $serviceId])
                </div>
            </div>
        </div>
    </div>

    {{-- New Row for Word Bubble and Geographic Map --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-6">
            <livewire:dashboard.widgets.word-bubble :start-date="$startDate" :end-date="$endDate" :service-id="auth()->user()->service_id" />
        </div>
        <div class="col-12 col-lg-6">
            <livewire:dashboard.widgets.geographic-map :start-date="$startDate" :end-date="$endDate" :service-id="auth()->user()->service_id" />
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Recent Captures Section -->
        <div class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm h-100">
                <!-- Minimal Header -->
                <div class="card-header border-0 py-3" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <div class="d-flex justify-content-between align-items-center text-white">
                        <div>
                            <h5 class="card-title mb-0 fw-semibold">
                                <i class="bi bi-activity me-2"></i>{{ __('dashboard.recent_captures') }}
                            </h5>
                        </div>
                        <div class="d-flex gap-4 align-items-center">
                            <div class="text-center">
                                <div class="h6 mb-0">{{ count($recentCaptures ?? []) }}</div>
                                <small class="opacity-75">{{ __('dashboard.total') }}</small>
                            </div>
                            <a href="{{ route('captured-data') }}" class="btn btn-light btn-sm px-3 py-1">
                                {{ __('dashboard.view_all') }} <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="card-body p-0">
                    @if(isset($recentCaptures) && count($recentCaptures) > 0)
                    <!-- Minimal Table -->
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr class="border-0">
                                    <th class="border-0 px-4 py-3 fw-semibold text-muted small">{{ __('dashboard.content') }}</th>
                                    <th class="border-0 px-3 py-3 fw-semibold text-muted small text-center">{{ __('dashboard.source') }}</th>
                                    <th class="border-0 px-3 py-3 fw-semibold text-muted small text-center">{{ __('dashboard.sentiment') }}</th>
                                    <th class="border-0 px-3 py-3 fw-semibold text-muted small text-center">{{ __('dashboard.time') }}</th>
                                    <th class="border-0 px-3 py-3 fw-semibold text-muted small text-center">{{ __('dashboard.action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentCaptures as $index => $capture)
                                <tr class="border-0" style="border-left: 3px solid transparent; transition: all 0.2s ease;">
                                    <!-- Content -->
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

                                    <!-- Source -->
                                    <td class="border-0 px-3 py-3 text-center">
                                        <div class="d-flex flex-column align-items-center">
                                            <i class="bi bi-globe2 text-primary mb-1"></i>
                                            <span class="small fw-medium">{{ $capture['source'] }}</span>
                                        </div>
                                    </td>

                                    <!-- Sentiment -->
                                    <td class="border-0 px-3 py-3 text-center">
                                        @if($capture['sentiment'] === 'positive')
                                        <span class="badge bg-success-subtle text-success-emphasis">
                                            <i class="bi bi-arrow-up me-1"></i>{{ __('dashboard.positive_sentiment') }}
                                        </span>
                                        @elseif($capture['sentiment'] === 'negative')
                                        <span class="badge bg-danger-subtle text-danger-emphasis">
                                            <i class="bi bi-arrow-down me-1"></i>{{ __('dashboard.negative_sentiment') }}
                                        </span>
                                        @else
                                        <span class="badge bg-secondary-subtle text-secondary-emphasis">
                                            <i class="bi bi-dash me-1"></i>{{ __('dashboard.neutral_sentiment') }}
                                        </span>
                                        @endif
                                    </td>

                                    <!-- Time -->
                                    <td class="border-0 px-3 py-3 text-center">
                                        <div class="text-muted small">{{ $capture['date_captured'] }}</div>
                                    </td>

                                    <!-- Actions -->
                                    <td class="border-0 px-3 py-3 text-center">
                                        <div class="dropdown">
                                            <button class="btn btn-outline-secondary btn-sm rounded-pill px-2 py-1"
                                                type="button"
                                                data-bs-toggle="dropdown">
                                                <i class="bi bi-three-dots"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                                <li><a class="dropdown-item" href="{{ $capture['link_to_source'] }}" target="_blank">
                                                        <i class="bi bi-box-arrow-up-right me-2"></i>{{ __('dashboard.view_source') }}
                                                    </a></li>
                                                <li><a class="dropdown-item" href="#">
                                                        <i class="bi bi-bookmark me-2"></i>{{ __('dashboard.save') }}
                                                    </a></li>
                                                <li>
                                                    <hr class="dropdown-divider">
                                                </li>
                                                <li><a class="dropdown-item" href="#">
                                                        <i class="bi bi-share me-2"></i>{{ __('dashboard.share') }}
                                                    </a></li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if(count($recentCaptures) >= 5)

                    @endif

                    @else
                    <!-- Empty State -->
                    <div class="text-center py-5">
                        <div class="mb-3">
                            <i class="bi bi-camera-video text-primary mb-3" style="font-size: 3rem; opacity: 0.5;"></i>
                        </div>
                        <h5 class="text-dark mb-2">{{ __('dashboard.no_captures_yet') }}</h5>
                        <p class="text-muted mb-4">{{ __('dashboard.start_monitoring_message') }}</p>
                        <a href="/monitoring-setup" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-2"></i>{{ __('dashboard.add_targets') }}
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-12 col-xl-4">
            <!-- Analytics -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-light border-0 py-3">
                    <h6 class="card-title mb-0 fw-semibold">
                        <i class="bi bi-graph-up me-2 text-success"></i>{{ __('dashboard.analytics') }}
                    </h6>
                </div>
                <div class="card-body">
                    <!-- Sentiment Stats -->
                    <div class="row g-2 mb-4">
                        <div class="col-4">
                            <div class="text-center p-3 bg-success-subtle rounded">
                                <div class="h5 mb-0 text-success">{{ $stats['sentimentChart']['positive'] ?? 0 }}</div>
                                <small class="text-muted">{{ __('dashboard.positive') }}</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="text-center p-3 bg-secondary-subtle rounded">
                                <div class="h5 mb-0 text-secondary">{{ $stats['sentimentChart']['neutral'] ?? 0 }}</div>
                                <small class="text-muted">{{ __('dashboard.neutral') }}</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="text-center p-3 bg-danger-subtle rounded">
                                <div class="h5 mb-0 text-danger">{{ $stats['sentimentChart']['negative'] ?? 0 }}</div>
                                <small class="text-muted">{{ __('dashboard.negative') }}</small>
                            </div>
                        </div>
                    </div>

                    <!-- Performance Metrics -->
                    <div class="row g-2">
                        <div class="col-6">
                            <div class="bg-primary-subtle rounded p-3 text-center">
                                <div class="h6 mb-0 text-primary">{{ $stats['capture_rate'] ?? '0%' }}</div>
                                <small class="text-muted">{{ __('dashboard.capture_rate') }}</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-info-subtle rounded p-3 text-center">
                                <div class="h6 mb-0 text-info">{{ $stats['accuracy'] ?? '0%' }}</div>
                                <small class="text-muted">{{ __('dashboard.accuracy') }}</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Alerts -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-light border-0 py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="card-title mb-0 fw-semibold">
                            <i class="bi bi-bell me-2 text-warning"></i>{{ __('dashboard.alerts') }}
                        </h6>
                        @if(isset($stats['unread_alerts']) && $stats['unread_alerts'] > 0)
                        <span class="badge bg-warning text-dark">{{ $stats['unread_alerts'] }}</span>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    @if(count($unreadAlerts ?? []) > 0)
                    @foreach($unreadAlerts as $alert)
                    <div class="alert alert-{{ $alert['priority'] === 'high' ? 'warning' : 'info' }} border-0 mb-3">
                        <div class="d-flex">
                            <i class="bi bi-{{ $alert['priority'] === 'high' ? 'exclamation-triangle' : 'info-circle' }} me-2"></i>
                            <div class="flex-grow-1">
                                <h6 class="alert-heading mb-1">{{ $alert['title'] }}</h6>
                                <p class="mb-1 small">{{ $alert['message'] }}</p>
                                <small class="text-muted">{{ $alert['created_at'] }}</small>
                            </div>
                        </div>
                    </div>
                    @endforeach
                    @else
                    <div class="text-center py-3">
                        <i class="bi bi-check-all text-success mb-2" style="font-size: 2rem; opacity: 0.5;"></i>
                        <p class="text-muted mb-0 small">{{ __('dashboard.all_clear') }}</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header  border-0 py-3" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            <h4 class="mb-0 fw-semibold text-white">{{ __('dashboard.system_overview') }}</h4>
        </div>
        <div class="card-body">
            <div class="row gy-4">

                <div class="col-md-6 col-lg-4">
                    <h6 class="fw-medium text-secondary mb-3">{{ __('dashboard.user_management') }}</h6>
                    <ul class="list-unstyled m-0">
                        <li class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                            <span>{{ __('dashboard.total_users') }}</span>
                            <span class="badge bg-primary rounded-pill px-3 py-1">{{ $userStats['total_users'] ?? 0 }}</span>
                        </li>
                        <li class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                            <span>{{ __('dashboard.active_users') }}</span>
                            <span class="badge bg-success rounded-pill px-3 py-1">{{ $userStats['active_users'] ?? 0 }}</span>
                        </li>
                        <li class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                            <span>{{ __('dashboard.users_with_alerts_enabled') }}</span>
                            <span class="badge bg-info rounded-pill px-3 py-1">{{ $userStats['users_with_alerts_enabled'] ?? 0 }}</span>
                        </li>
                        <li class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                            <span>{{ __('dashboard.users_monitoring_keywords') }}</span>
                            <span class="badge bg-secondary rounded-pill px-3 py-1">{{ $userStats['users_with_keywords'] ?? 0 }}</span>
                        </li>
                        <li class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                            <span>{{ __('dashboard.users_tracking_competitors') }}</span>
                            <span class="badge bg-warning rounded-pill px-3 py-1 text-dark">{{ $userStats['users_with_competitors'] ?? 0 }}</span>
                        </li>
                        <li class="d-flex justify-content-between align-items-center">
                            <span>{{ __('dashboard.total_departments') }}</span>
                            <span class="badge bg-dark rounded-pill px-3 py-1">{{ $userStats['total_departments'] ?? 0 }}</span>
                        </li>
                    </ul>
                </div>

                <div class="col-md-6 col-lg-4">
                    <h6 class="fw-medium text-secondary mb-3">{{ __('dashboard.alert_conditions') }}</h6>
                    <ul class="list-unstyled m-0">
                        <li class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                            <span>{{ __('dashboard.total_conditions') }}</span>
                            <span class="badge bg-primary rounded-pill px-3 py-1">{{ $alertConditionStats['total_conditions'] ?? 0 }}</span>
                        </li>
                        <li class="d-flex justify-content-between align-items-center mb-3 pb-1 border-bottom">
                            <span>{{ __('dashboard.active_conditions') }}</span>
                            <span class="badge bg-success rounded-pill px-3 py-1">{{ $alertConditionStats['active_conditions'] ?? 0 }}</span>
                        </li>
                        <li class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                            <span class="text-capitalize">{{ __('dashboard.critical_severity_alerts') }}</span>
                            <span class="badge bg-danger rounded-pill px-3 py-1">
                                {{ $alertConditionStats['conditions_by_severity']['critical'] ?? 0 }}
                            </span>
                        </li>
                        <li class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                            <span class="text-capitalize">{{ __('dashboard.high_severity_alerts') }}</span>
                            <span class="badge bg-warning text-dark rounded-pill px-3 py-1">
                                {{ $alertConditionStats['conditions_by_severity']['high'] ?? 0 }}
                            </span>
                        </li>
                        <li class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                            <span class="text-capitalize">{{ __('dashboard.medium_severity_alerts') }}</span>
                            <span class="badge bg-info rounded-pill px-3 py-1">
                                {{ $alertConditionStats['conditions_by_severity']['medium'] ?? 0 }}
                            </span>
                        </li>
                        <li class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                            <span class="text-capitalize">{{ __('dashboard.low_severity_alerts') }}</span>
                            <span class="badge bg-secondary rounded-pill px-3 py-1">
                                {{ $alertConditionStats['conditions_by_severity']['low'] ?? 0 }}
                            </span>
                        </li>
                    </ul>
                </div>

                <div class="col-md-6 col-lg-4">
                    <h6 class="fw-medium text-secondary mb-3">{{ __('dashboard.categories_overview') }}</h6>
                    <ul class="list-unstyled m-0">
                        @forelse($categoryStats as $category)
                        <li class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                            <span>{{ $category['name'] }}</span>
                            <span>
                                <span class="badge bg-primary rounded-pill px-2 py-1 me-2" title="Keywords">{{ $category['keyword_count'] }} K</span>
                                <span class="badge bg-info rounded-pill px-2 py-1" title="Competitors">{{ $category['competitor_count'] }} C</span>
                            </span>
                        </li>
                        @empty
                        <li class="text-muted text-center py-3">{{ __('dashboard.no_categories_defined') }}</li>
                        @endforelse
                    </ul>
                </div>

            </div>
        </div>
    </div>


    <style>
        .sentiment-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
        }

        .nav-pills .nav-link {
            border-radius: 0.375rem;
            font-weight: 500;
            color: #6b7280;
        }

        .nav-pills .nav-link.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-group .btn {
            border-radius: 0.375rem;
        }

        .btn-group .btn:not(:last-child) {
            border-right: 1px solid #e5e7eb;
        }

        .card {
            transition: all 0.2s ease;
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .dropdown-menu {
            border: none;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .alert-dismissible .btn-close {
            padding: 0.375rem 0.75rem;
        }

        /* Chart container styles to prevent vertical growth */
        /* These styles are now primarily for DataAnalytics, but kept generally for consistency */
        .chart-container {
            position: relative;
            height: 300px !important;
            max-height: 300px !important;
            width: 100%;
            overflow: hidden;
        }

        .chart-container canvas {
            position: absolute;
            top: 0;
            left: 0;
            width: 100% !important;
            height: 100% !important;
            max-height: 300px !important;
        }

        /* Ensure tab content doesn't grow */
        .tab-content {
            min-height: 350px;
            max-height: 400px;
            overflow: hidden;
        }

        .tab-pane {
            height: 350px;
            max-height: 400px;
            overflow: hidden;
        }

        /* Custom styles for map and word bubble containers */
        #word-bubble-container,
        #mapid {
            height: 400px;
            /* Adjust height as needed */
            width: 100%;
        }

        @media (max-width: 768px) {
            .nav-pills {
                flex-direction: column;
            }

            .nav-pills .nav-link {
                text-align: center;
                margin-bottom: 0.25rem;
            }

            .chart-container {
                height: 250px !important;
                max-height: 250px !important;
            }

            #word-bubble-container,
            #mapid {
                height: 300px;
                /* Smaller height for mobile */
            }
        }
    </style>
</div>