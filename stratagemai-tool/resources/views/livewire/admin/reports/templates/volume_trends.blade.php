@extends('livewire.admin.reports.templates.base')

@section('content')
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-value">{{ number_format($data['total_mentions']) }}</div>
        <div class="stat-label">{{ __('reports.total_mentions') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ number_format($data['peak_day']['mentions'] ?? 0) }}</div>
        <div class="stat-label">{{ __('reports.peak_day_volume') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ number_format($data['average_daily_mentions'], 0) }}</div>
        <div class="stat-label">{{ __('reports.avg_daily_mentions') }}</div>
    </div>
</div>

<div class="section">
    <div class="section-title">{{ __('reports.daily_volume_trends') }}</div>
    <div class="chart-container">
        <canvas id="dailyVolumeChart"></canvas>
    </div>
</div>

<div class="section">
    <div class="section-title">{{ __('reports.weekly_aggregates') }}</div>
    <div class="chart-container">
        <canvas id="weeklyVolumeChart"></canvas>
    </div>
</div>

<div class="section">
    <div class="section-title">{{ __('reports.volume_by_content_type') }}</div>
    <div class="chart-container">
        <canvas id="contentTypeVolumeChart"></canvas>
    </div>
</div>
@endsection

@section('charts')
// Daily Volume Chart
new Chart(
document.getElementById('dailyVolumeChart').getContext('2d'),
{
type: 'bar',
data: {
labels: {!! json_encode(array_column($data['daily_trends'], 'date')) !!},
datasets: [{
label: 'Daily Mentions',
data: {!! json_encode(array_column($data['daily_trends'], 'value')) !!},
backgroundColor: 'rgba(52, 152, 219, 0.7)',
borderColor: 'rgba(52, 152, 219, 1)',
borderWidth: 1
}]
},
options: {
responsive: true,
maintainAspectRatio: false,
scales: {
y: {
beginAtZero: true
}
}
}
}
);

// Weekly Volume Chart
new Chart(
document.getElementById('weeklyVolumeChart').getContext('2d'),
{
type: 'line',
data: {
labels: {!! json_encode(array_column($data['weekly_aggregates'], 'week_start')) !!},
datasets: [
{
label: 'Mentions',
data: {!! json_encode(array_column($data['weekly_aggregates'], 'count')) !!},
borderColor: '#3498db',
backgroundColor: 'rgba(52, 152, 219, 0.1)',
borderWidth: 2,
tension: 0.3,
fill: true,
yAxisID: 'y'
},
{
label: 'Avg. Sentiment',
data: {!! json_encode(array_column($data['weekly_aggregates'], 'average_sentiment')) !!},
borderColor: '#e74c3c',
backgroundColor: 'rgba(231, 76, 60, 0.1)',
borderWidth: 2,
tension: 0.3,
fill: true,
type: 'line',
yAxisID: 'y1'
}
]
},
options: {
responsive: true,
maintainAspectRatio: false,
scales: {
y: {
type: 'linear',
display: true,
position: 'left',
beginAtZero: true
},
y1: {
type: 'linear',
display: true,
position: 'right',
min: -1,
max: 1,
grid: {
drawOnChartArea: false
}
}
}
}
}
);

// Content Type Volume Chart
new Chart(
document.getElementById('contentTypeVolumeChart').getContext('2d'),
{
type: 'bar',
data: {
labels: {!! json_encode(array_keys($data['content_type_trends'])) !!},
datasets: [{
label: 'Mentions by Content Type',
data: {!! json_encode(array_values($data['content_type_trends'])) !!},
backgroundColor: [
'#3498db', '#2ecc71', '#f39c12', '#e74c3c', '#9b59b6',
'#1abc9c', '#d35400', '#34495e', '#16a085', '#c0392b'
]
}]
},
options: {
responsive: true,
maintainAspectRatio: false,
scales: {
y: {
beginAtZero: true
}
}
}
}
);
@endsection