<div class="card border-0 shadow-sm mb-4" x-data="{ activeTab: @entangle('activeTab').live }">
    <div class="card-header bg-white border-bottom">
        <h5 class="card-title mb-0">{{ __('dashboard.data_analytics_overview') }}</h5>
    </div>
    <div class="card-body">
        <div class="mb-3">
            <ul class="nav nav-pills nav-fill" id="chartTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link" :class="{ 'active': activeTab === 'trends' }" id="trends-tab" data-bs-toggle="pill" data-bs-target="#trends" type="button" role="tab" aria-controls="trends" aria-selected="true">{{ __('dashboard.capture_trends') }}</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" :class="{ 'active': activeTab === 'sentiment' }" id="sentiment-tab" data-bs-toggle="pill" data-bs-target="#sentiment" type="button" role="tab" aria-controls="sentiment" aria-selected="false">{{ __('dashboard.sentiment_analysis') }}</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" :class="{ 'active': activeTab === 'sources' }" id="sources-tab" data-bs-toggle="pill" data-bs-target="#sources" type="button" role="tab" aria-controls="sources" aria-selected="false">{{ __('dashboard.top_sources') }}</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" :class="{ 'active': activeTab === 'keywords' }" id="keywords-tab" data-bs-toggle="pill" data-bs-target="#keywords" type="button" role="tab" aria-controls="keywords" aria-selected="false">{{ __('app.keywords') }}</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" :class="{ 'active': activeTab === 'competitors' }" id="competitors-tab" data-bs-toggle="pill" data-bs-target="#competitors" type="button" role="tab" aria-controls="competitors" aria-selected="false">{{ __('app.competitors') }}</button>
                </li>
            </ul>
        </div>

        <div class="tab-content" id="chartTabsContent">
            <div class="tab-pane fade" :class="{ 'show active': activeTab === 'trends' }" id="trends" role="tabpanel" aria-labelledby="trends-tab">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="text-muted mb-0">{{ __('dashboard.data_captures_over_time') }} ({{ __('dashboard.for_selected_period') }})</h6>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-secondary {{ (\Carbon\Carbon::parse($startDate)->eq(\Carbon\Carbon::today()->subDays(6)) && \Carbon\Carbon::parse($endDate)->eq(\Carbon\Carbon::today())) ? 'active' : '' }}" wire:click="setDateRangeByPeriod(7)">{{ __('dashboard.last_7_days') }}</button>
                        <button type="button" class="btn btn-outline-secondary {{ (\Carbon\Carbon::parse($startDate)->eq(\Carbon\Carbon::today()->subDays(29)) && \Carbon\Carbon::parse($endDate)->eq(\Carbon\Carbon::today())) ? 'active' : '' }}" wire:click="setDateRangeByPeriod(30)">{{ __('dashboard.last_30_days') }}</button>
                        <button type="button" class="btn btn-outline-secondary {{ (\Carbon\Carbon::parse($startDate)->eq(\Carbon\Carbon::today()->subDays(89)) && \Carbon\Carbon::parse($endDate)->eq(\Carbon\Carbon::today())) ? 'active' : '' }}" wire:click="setDateRangeByPeriod(90)">{{ __('dashboard.last_90_days') }}</button>
                    </div>
                </div>
                <div class="chart-container">
                    <canvas id="trendsChart"></canvas>
                </div>
            </div>

            <div class="tab-pane fade" :class="{ 'show active': activeTab === 'sentiment' }" id="sentiment" role="tabpanel" aria-labelledby="sentiment-tab">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="text-muted mb-0">{{ __('dashboard.sentiment_distribution') }}</h6>
                    <small class="text-muted">{{ __('dashboard.for_selected_period') }}</small>
                </div>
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
                                <div class="h4 text-success mb-0">{{ $sentimentChart['positive'] ?? 0 }}</div>
                                <small class="text-muted">{{ round(($sentimentChart['positive'] ?? 0) / max(array_sum($sentimentChart ?? []), 1) * 100) }}%</small>
                            </div>
                            <div class="mb-3">
                                <div class="d-flex align-items-center mb-1">
                                    <div class="sentiment-indicator bg-secondary me-2"></div>
                                    <span class="fw-medium">Neutral</span>
                                </div>
                                <div class="h4 text-secondary mb-0">{{ $sentimentChart['neutral'] ?? 0 }}</div>
                                <small class="text-muted">{{ round(($sentimentChart['neutral'] ?? 0) / max(array_sum($sentimentChart ?? []), 1) * 100) }}%</small>
                            </div>
                            <div class="mb-3">
                                <div class="d-flex align-items-center mb-1">
                                    <div class="sentiment-indicator bg-danger me-2"></div>
                                    <span class="fw-medium">Negative</span>
                                </div>
                                <div class="h4 text-danger mb-0">{{ $sentimentChart['negative'] ?? 0 }}</div>
                                <small class="text-muted">{{ round(($sentimentChart['negative'] ?? 0) / max(array_sum($sentimentChart ?? []), 1) * 100) }}%</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" :class="{ 'show active': activeTab === 'sources' }" id="sources" role="tabpanel" aria-labelledby="sources-tab">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="text-muted mb-0">{{ __('dashboard.top_data_sources') }}</h6>
                    <small class="text-muted">Captures by source (For selected period)</small>
                </div>
                <div class="chart-container">
                    <canvas id="sourcesChart"></canvas>
                </div>
            </div>

            <div class="tab-pane fade" :class="{ 'show active': activeTab === 'keywords' }" id="keywords" role="tabpanel" aria-labelledby="keywords-tab">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="text-muted mb-0">{{ __('dashboard.keyword_performance') }}</h6>
                    <small class="text-muted">Most captured keywords (For selected period)</small>
                </div>
                <div class="chart-container">
                    <canvas id="keywordsChart"></canvas>
                </div>
            </div>

            <div class="tab-pane fade" :class="{ 'show active': activeTab === 'competitors' }" id="competitors" role="tabpanel" aria-labelledby="competitors-tab">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="text-muted mb-0">{{ __('dashboard.competitor_mentions') }}</h6>
                    <small class="text-muted">Activity over time (For selected period)</small>
                </div>
                <div class="chart-container">
                    <canvas id="competitorsChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        let trendsChart, sentimentChart, sourcesChart, keywordsChart, competitorsChart;

        // Function to activate Bootstrap tab (defined once in the script block)
        const activateTab = (tabId) => {
            setTimeout(() => {
                let triggerEl = document.querySelector('#chartTabs button[data-bs-target="#' + tabId + '"]');
                if (triggerEl) {
                    let tab = new bootstrap.Tab(triggerEl);
                    tab.show();
                }
            }, 100);
        };

        // Initialize charts on Livewire's initialization
        document.addEventListener('livewire:initialized', () => {
            initializeCharts();

            // Initial tab activation when Livewire is ready and Alpine's activeTab is set
            // This will activate the tab based on the @entangle('activeTab') value
            activateTab(Alpine.raw(activeTab)); // Access the raw value from Alpine.js

            // Listen for analytics data refresh from Livewire
            Livewire.on('analyticsDataRefreshed', (data) => {
                console.log('Analytics data refreshed via Livewire event', data);
                updateCharts(data[0]); // Data is passed as an array
                // Assuming 'activeTab' is also part of the refreshed data or Livewire updates it
                if (data[0] && data[0].activeTab) {
                   
                    activateTab(data[0].activeTab);
                }
            });

            // Listen for explicit tab change events from Livewire component
            // These can be used if you have specific Livewire methods that only change the tab
            Livewire.on('tabInitialized', (data) => {
                if (data[0] && data[0].activeTab) {
                    activateTab(data[0].activeTab);
                }
            });
            Livewire.on('tabChanged', (data) => {
                if (data[0] && data[0].activeTab) {
                    activateTab(data[0].activeTab);
                }
            });


            // Handle Bootstrap tab clicks to update Livewire state
            document.getElementById('chartTabs').addEventListener('shown.bs.tab', function(event) {
                let newActiveTabId = event.target.getAttribute('data-bs-target').substring(1); // Remove '#'
                // Update the Livewire component's activeTab property
                if (typeof Livewire !== 'undefined' && typeof $wire !== 'undefined') {
                    $wire.setActiveTab(newActiveTabId);
                }
            });
        });

        // Function to initialize/re-initialize charts (already mostly correct)
        function initializeCharts() {
            if (trendsChart) trendsChart.destroy();
            if (sentimentChart) sentimentChart.destroy();
            if (sourcesChart) sourcesChart.destroy();
            if (keywordsChart) keywordsChart.destroy();
            if (competitorsChart) competitorsChart.destroy();

            const trendsCtx = document.getElementById('trendsChart');
            if (trendsCtx) {
                trendsChart = new Chart(trendsCtx.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: @json(collect($captureTrends)->pluck('date')),
                        datasets: [{
                            label: 'Captures',
                            data: @json(collect($captureTrends)->pluck('count')),
                            borderColor: 'rgb(75, 192, 192)',
                            backgroundColor: 'rgba(75, 192, 192, 0.1)',
                            tension: 0.1,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.1)'
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                }
                            }
                        }
                    }
                });
            }

            const sentimentCtx = document.getElementById('sentimentChart');
            if (sentimentCtx) {
                sentimentChart = new Chart(sentimentCtx.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: ['Positive', 'Neutral', 'Negative'],
                        datasets: [{
                            data: @json([
                                $sentimentChart['positive'] ?? 0,
                                $sentimentChart['neutral'] ?? 0,
                                $sentimentChart['negative'] ?? 0
                            ]),
                            backgroundColor: [
                                'rgba(34, 197, 94, 0.8)',
                                'rgba(156, 163, 175, 0.8)',
                                'rgba(239, 68, 68, 0.8)'
                            ],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                });
            }

            const sourcesCtx = document.getElementById('sourcesChart');
            if (sourcesCtx) {
                sourcesChart = new Chart(sourcesCtx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: @json(collect($topSources)->pluck('source')),
                        datasets: [{
                            label: 'Captures',
                            data: @json(collect($topSources)->pluck('count')),
                            backgroundColor: 'rgba(59, 130, 246, 0.8)',
                            borderColor: 'rgb(59, 130, 246)',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.1)'
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                }
                            }
                        }
                    }
                });
            }

            const keywordsCtx = document.getElementById('keywordsChart');
            if (keywordsCtx) {
                keywordsChart = new Chart(keywordsCtx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: @json(collect($topKeywords)->pluck('name')),
                        datasets: [{
                            label: 'Mentions',
                            data: @json(collect($topKeywords)->pluck('count')),
                            backgroundColor: 'rgba(168, 85, 247, 0.8)',
                            borderColor: 'rgb(168, 85, 247)',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.1)'
                                }
                            },
                            y: {
                                grid: {
                                    display: false
                                }
                            }
                        }
                    }
                });
            }

            const competitorsCtx = document.getElementById('competitorsChart');
            if (competitorsCtx) {
                competitorsChart = new Chart(competitorsCtx.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: @json(collect($topCompetitors)->pluck('name')),
                        datasets: [{
                            label: 'Mentions',
                            data: @json(collect($topCompetitors)->pluck('count')),
                            borderColor: 'rgb(255, 99, 132)',
                            backgroundColor: 'rgba(255, 99, 132, 0.1)',
                            tension: 0.1,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top'
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: {
                                    color: 'rgba(0, 0, 0, 0.1)'
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                }
                            }
                        }
                    }

                });
            }

            // Function to update charts (already correct)
            function updateCharts(data) {
                if (trendsChart && data.captureTrends) {
                    trendsChart.data.labels = data.captureTrends.map(item => item.date);
                    trendsChart.data.datasets[0].data = data.captureTrends.map(item => item.count);
                    trendsChart.update();
                }
                if (sentimentChart && data.sentimentChart) {
                    sentimentChart.data.datasets[0].data = [
                        data.sentimentChart.positive,
                        data.sentimentChart.neutral,
                        data.sentimentChart.negative
                    ];
                    sentimentChart.update();
                }
                if (sourcesChart && data.topSources) {
                    sourcesChart.data.labels = data.topSources.map(item => item.source);
                    sourcesChart.data.datasets[0].data = data.topSources.map(item => item.count);
                    sourcesChart.update();
                }
                if (keywordsChart && data.topKeywords) {
                    keywordsChart.data.labels = data.topKeywords.map(item => item.name);
                    keywordsChart.data.datasets[0].data = data.topKeywords.map(item => item.count);
                    keywordsChart.update();
                }
                if (competitorsChart && data.topCompetitors) {
                    competitorsChart.data.labels = data.topCompetitors.map(item => item.name);
                    competitorsChart.data.datasets[0].data = data.topCompetitors.map(item => item.count);
                    competitorsChart.update();
                }
            }
        }
    </script>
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
            background-color: #3b82f6;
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