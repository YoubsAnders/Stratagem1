<div>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="text-muted mb-0">{{ __('dashboard.top_data_sources') }}</h6>
        <small class="text-muted">{{ __('dashboard.captures_by_source') }}</small>
    </div>
    <div class="chart-container">
        <canvas id="sourcesChart"></canvas>
    </div>

    @script
    <script>
        let sourcesChart;

        const initializeSourcesChart = (data) => {
            const sourcesCtx = document.getElementById('sourcesChart');
            if (sourcesCtx) {
                if (sourcesChart) sourcesChart.destroy();
                sourcesChart = new Chart(sourcesCtx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: data.map(item => item.source),
                        datasets: [{
                            label: '{{ __("dashboard.captures") }}',
                            data: data.map(item => item.count),
                            backgroundColor: 'rgba(132, 60, 234, 0.8)',
                            borderColor: 'rgba(145, 51, 232, 1)',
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
        };

        initializeSourcesChart(@json($topSources));

        Livewire.on('sourcesChartDataUpdated', (data) => {
            initializeSourcesChart(data[0]);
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