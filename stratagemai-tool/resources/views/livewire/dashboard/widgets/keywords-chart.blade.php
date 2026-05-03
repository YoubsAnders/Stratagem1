<div>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="text-muted mb-0">{{ __('dashboard.keyword_performance') }}</h6>
        <small class="text-muted">{{ __('dashboard.most_captured_keywords') }}</small>
    </div>
    <div class="chart-container">
        <canvas id="keywordsChart"></canvas>
    </div>

    @script
    <script>
        let keywordsChart;

        const initializeKeywordsChart = (data) => {
            const keywordsCtx = document.getElementById('keywordsChart');
            if (keywordsCtx) {
                if (keywordsChart) keywordsChart.destroy();
                keywordsChart = new Chart(keywordsCtx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: data.map(item => item.name),
                        datasets: [{
                            label: '{{ __("dashboard.mentions") }}',
                            data: data.map(item => item.count),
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
        };

        initializeKeywordsChart(@json($topKeywords));

        Livewire.on('keywordsChartDataUpdated', (data) => {
            initializeKeywordsChart(data[0]);
        });
    </script>
    @endscript

    <style>
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
    </style>
</div>