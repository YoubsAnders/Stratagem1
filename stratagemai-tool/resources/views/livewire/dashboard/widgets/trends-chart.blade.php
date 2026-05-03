<div>
    <div class="d-flex justify-content-between align-items-center mb-3 py-2">
        <h6 class="text-muted mb-0">{{ __('dashboard.data_captures_over_time') }}</h6>
        <!-- <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-outline-secondary {{ ($startDate && $endDate && \Carbon\Carbon::parse($startDate)->eq(\Carbon\Carbon::today()->subDays(6)) && \Carbon\Carbon::parse($endDate)->eq(\Carbon\Carbon::today())) ? 'active' : '' }}" wire:click="setDateRangeByPeriod(7)">7D</button>
            <button type="button" class="btn btn-outline-secondary {{ ($startDate && $endDate && \Carbon\Carbon::parse($startDate)->eq(\Carbon\Carbon::today()->subDays(29)) && \Carbon\Carbon::parse($endDate)->eq(\Carbon\Carbon::today())) ? 'active' : '' }}" wire:click="setDateRangeByPeriod(30)">30D</button>
            <button type="button" class="btn btn-outline-secondary {{ ($startDate && $endDate && \Carbon\Carbon::parse($startDate)->eq(\Carbon\Carbon::today()->subDays(89)) && \Carbon\Carbon::parse($endDate)->eq(\Carbon\Carbon::today())) ? 'active' : '' }}" wire:click="setDateRangeByPeriod(90)">90D</button>
        </div> -->
    </div>
    <div class="chart-container">
        <canvas id="trendsChart"></canvas>
    </div>

    @script
    <script>
        let trendsChart;

        const initializeTrendsChart = (data) => {
            const trendsCtx = document.getElementById('trendsChart');
            if (trendsCtx) {
                if (trendsChart) trendsChart.destroy();
                trendsChart = new Chart(trendsCtx.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: data.map(item => item.date),
                        datasets: [{
                            label: '{{ __("dashboard.captures") }}',
                            data: data.map(item => item.count),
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
        };

        initializeTrendsChart(@json($captureTrends));

        Livewire.on('trendsChartDataUpdated', (data) => {
            initializeTrendsChart(data[0]); // Data is passed as an array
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
    </style>
</div>