<div>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="text-muted mb-0">{{ __('dashboard.competitor_mentions') }}</h6>
        <small class="text-muted">{{ __('dashboard.activity_over_time_selected_period') }}</small>
    </div>
    <div class="chart-container">
        <canvas id="competitorsChart"></canvas>
    </div>

    @script
    <script>
        let competitorsChart;

        const initializeCompetitorsChart = (data) => {
            const competitorsCtx = document.getElementById('competitorsChart');
            if (competitorsCtx) {
                if (competitorsChart) competitorsChart.destroy();
                competitorsChart = new Chart(competitorsCtx.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: data.map(item => item.name),
                        datasets: [{
                            label: '{{ __("dashboard.mentions") }}',
                            data: data.map(item => item.count),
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
        };

        initializeCompetitorsChart(@json($topCompetitors));

        Livewire.on('competitorsChartDataUpdated', (data) => {
            initializeCompetitorsChart(data[0]);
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