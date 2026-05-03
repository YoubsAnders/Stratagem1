<div>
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
                        <span class="fw-medium">{{ __('dashboard.positive') }}</span>
                    </div>
                    <div class="h4 text-success mb-0">{{ $sentimentChart['positive'] ?? 0 }}</div>
                    <small class="text-muted">{{ round(($sentimentChart['positive'] ?? 0) / max(array_sum($sentimentChart ?? []), 1) * 100) }}%</small>
                </div>
                <div class="mb-3">
                    <div class="d-flex align-items-center mb-1">
                        <div class="sentiment-indicator bg-secondary me-2"></div>
                        <span class="fw-medium">{{ __('dashboard.neutral') }}</span>
                    </div>
                    <div class="h4 text-secondary mb-0">{{ $sentimentChart['neutral'] ?? 0 }}</div>
                    <small class="text-muted">{{ round(($sentimentChart['neutral'] ?? 0) / max(array_sum($sentimentChart ?? []), 1) * 100) }}%</small>
                </div>
                <div class="mb-3">
                    <div class="d-flex align-items-center mb-1">
                        <div class="sentiment-indicator bg-danger me-2"></div>
                        <span class="fw-medium">{{ __('dashboard.negative') }}</span>
                    </div>
                    <div class="h4 text-danger mb-0">{{ $sentimentChart['negative'] ?? 0 }}</div>
                    <small class="text-muted">{{ round(($sentimentChart['negative'] ?? 0) / max(array_sum($sentimentChart ?? []), 1) * 100) }}%</small>
                </div>
            </div>
        </div>
    </div>

    @script
    <script>
        let sentimentChart;

        const initializeSentimentChart = (data) => {
            const sentimentCtx = document.getElementById('sentimentChart');
            if (sentimentCtx) {
                if (sentimentChart) sentimentChart.destroy();
                sentimentChart = new Chart(sentimentCtx.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: ['{{ __("dashboard.positive_label") }}', '{{ __("dashboard.neutral_label") }}', '{{ __("dashboard.negative_label") }}'],
                        datasets: [{
                            data: [
                                data.positive ?? 0,
                                data.neutral ?? 0,
                                data.negative ?? 0
                            ],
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
        };

        initializeSentimentChart(@json($sentimentChart));

        Livewire.on('sentimentChartDataUpdated', (data) => {
            initializeSentimentChart(data[0]);
        });
    </script>
    @endscript

    <style>
        .chart-container {
            position: relative;
            height: 300px;
            /* Adjust as needed */
            width: 100%;
        }

        .sentiment-indicator {
            width: 1rem;
            height: 1rem;
            border-radius: 50%;
        }
    </style>
</div>