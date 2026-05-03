@extends('livewire.admin.reports.templates.base')
@section('content')
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-value">{{ number_format($data['overall_sentiment'], 2) }}</div>
        <div class="stat-label">{{ __('reports.average_sentiment') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ number_format($data['sentiment_distribution']['positive'] ?? 0) }}</div>
        <div class="stat-label">{{ __('reports.positive_mentions') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ number_format($data['sentiment_distribution']['negative'] ?? 0) }}</div>
        <div class="stat-label">{{ __('reports.negative_mentions') }}</div>
    </div>
</div>

<div class="section">
    <div class="section-title">{{ __('reports.sentiment_trends') }}</div>
    <div class="chart-container">
        <canvas id="sentimentTrendChart"></canvas>
    </div>
</div>

<div class="section">
    <div class="section-title">{{ __('reports.sentiment_by_content_type') }}</div>
    <div class="chart-container">
        <canvas id="sentimentByContentChart"></canvas>
    </div>
</div>

<div class="section">
    <div class="section-title">{{ __('reports.sentiment_by_source') }}</div>
    <div class="chart-container">
        <canvas id="sentimentBySourceChart"></canvas>
    </div>
</div>
@endsection

@section('charts')
// Convert collections to arrays before using array_column
@php
$sentimentTrends = $data['sentiment_trends']->toArray();
$byContentType = $data['by_content_type']->toArray();
$bySource = $data['by_source']->toArray();
@endphp

// Sentiment Trend Chart
new Chart(
document.getElementById('sentimentTrendChart').getContext('2d'),
{
type: 'bar',
data: {
labels: {!! json_encode(array_column($sentimentTrends, 'date')) !!},
datasets: [
{
label: 'Positive',
data: {!! json_encode(array_column($sentimentTrends, 'positive')) !!},
backgroundColor: '#2ecc71'
},
{
label: 'Neutral',
data: {!! json_encode(array_column($sentimentTrends, 'neutral')) !!},
backgroundColor: '#f39c12'
},
{
label: 'Negative',
data: {!! json_encode(array_column($sentimentTrends, 'negative')) !!},
backgroundColor: '#e74c3c'
}
]
},
options: {
responsive: true,
maintainAspectRatio: false,
scales: {
x: { stacked: true },
y: { stacked: true }
}
}
}
);

// Sentiment by Content Type
new Chart(
document.getElementById('sentimentByContentChart').getContext('2d'),
{
type: 'bar',
data: {
labels: {!! json_encode(array_keys($byContentType)) !!},
datasets: [
{
label: 'Positive',
data: {!! json_encode(array_column($byContentType, 'positive')) !!},
backgroundColor: '#2ecc71'
},
{
label: 'Neutral',
data: {!! json_encode(array_column($byContentType, 'neutral')) !!},
backgroundColor: '#f39c12'
},
{
label: 'Negative',
data: {!! json_encode(array_column($byContentType, 'negative')) !!},
backgroundColor: '#e74c3c'
}
]
},
options: {
responsive: true,
maintainAspectRatio: false,
scales: {
x: { stacked: true },
y: { stacked: true }
}
}
}
);

// Sentiment by Source
new Chart(
document.getElementById('sentimentBySourceChart').getContext('2d'),
{
type: 'bar',
data: {
labels: {!! json_encode(array_keys($bySource)) !!},
datasets: [
{
label: 'Average Sentiment',
data: {!! json_encode(array_column($bySource, 'average_sentiment')) !!},
backgroundColor: '#3498db'
},
{
label: 'Mention Count',
data: {!! json_encode(array_column($bySource, 'count')) !!},
backgroundColor: '#95a5a6',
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
min: -1,
max: 1
},
y1: {
type: 'linear',
display: true,
position: 'right',
beginAtZero: true,
grid: {
drawOnChartArea: false
}
}
}
}
}
);
@endsection