<!DOCTYPE html>
<html>

<head>
    <title>{{ $report->name }} - {{ now()->format('Y-m-d') }}</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
            font-size: 12px;
        }

        .header {
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .title {
            font-size: 20px;
            font-weight: bold;
            color: #2c3e50;
        }

        .subtitle {
            font-size: 14px;
            color: #7f8c8d;
            margin-top: 5px;
        }

        .period {
            font-size: 12px;
            color: #95a5a6;
        }

        .section {
            margin-bottom: 30px;
            page-break-inside: avoid;
        }

        .section-title {
            font-size: 16px;
            font-weight: bold;
            color: #34495e;
            border-bottom: 1px solid #ecf0f1;
            padding-bottom: 5px;
            margin-bottom: 15px;
        }

        .stat-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: #f8f9fa;
            border-radius: 5px;
            padding: 15px;
            border-left: 4px solid #3498db;
        }

        .stat-value {
            font-size: 18px;
            font-weight: bold;
            color: #2c3e50;
        }

        .stat-label {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 11px;
        }

        th {
            background-color: #f2f2f2;
            text-align: left;
            padding: 8px;
            font-weight: 600;
            color: #34495e;
            border-bottom: 2px solid #ddd;
        }

        td {
            padding: 8px;
            border-bottom: 1px solid #eee;
        }

        .chart-container {
            width: 100%;
            height: 350px;
            margin: 20px 0;
            page-break-inside: avoid;
        }

        .page-break {
            page-break-after: always;
        }

        .footer {
            margin-top: 30px;
            padding-top: 10px;
            border-top: 1px solid #eee;
            font-size: 10px;
            color: #95a5a6;
            text-align: center;
        }
    </style>
</head>

<body>
    <div class="header">
        <div class="title">{{ $report->name }}</div>
        <div class="subtitle">{{ ucfirst(str_replace('_', ' ', $report->type)) }} Report</div>
        <div class="period">
            Period: {{ $report->period_start->format('M j, Y') }} to {{ $report->period_end->format('M j, Y') }} |
            Generated: {{ now()->format('M j, Y H:i') }}
        </div>
    </div>

    @yield('content')

    <div class="footer">
        {{ config('app.name') }} | Confidential
    </div>

    <script>
        // Register plugins
        Chart.register(ChartDataLabels);

        // Default chart config
        Chart.defaults.font.family = 'DejaVu Sans';
        Chart.defaults.font.size = 10;
        Chart.defaults.color = '#7f8c8d';
        Chart.defaults.plugins.legend.position = 'bottom';
        Chart.defaults.plugins.tooltip.backgroundColor = 'rgba(0, 0, 0, 0.7)';
        Chart.defaults.plugins.datalabels.color = '#2c3e50';
        Chart.defaults.plugins.datalabels.anchor = 'end';
        Chart.defaults.plugins.datalabels.align = 'start';

        // Wait for everything to load
        window.addEventListener('load', function() {
            @yield('charts')

            // Signal when charts are rendered
            setTimeout(function() {
                window.status = 'charts-rendered';
            }, 1000);
        });
    </script>
</body>

</html>