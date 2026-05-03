@extends('livewire.admin.reports.templates.base')

@section('content')
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-value">{{ number_format($data['total_mentions']) }}</div>
        <div class="stat-label">{{ __('reports.total_mentions') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ number_format(count($data['breakdown'])) }}</div>
        <div class="stat-label">{{ __('reports.content_types') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ $data['top_content_type'] }}</div>
        <div class="stat-label">{{ __('reports.most_frequent_type') }}</div>
    </div>
</div>

<div class="section">
    <div class="section-title">{{ __('reports.content_distribution') }}</div>
    <div class="chart-container">
        <canvas id="contentDistributionChart"></canvas>
    </div>
</div>

<div class="section">
    <div class="section-title">{{ __('reports.sentiment_by_content_type') }}</div>
    <div class="chart-container">
        <canvas id="contentSentimentChart"></canvas>
    </div>
</div>

<div class="section">
    <div class="section-title">{{ __('reports.top_sources_by_content_type') }}</div>
    <div class="chart-container">
        <canvas id="contentSourcesChart"></canvas>
    </div>
</div>
@endsection

@section('charts')
// Content Distribution Chart
new Chart(
document.getElementById('contentDistributionChart').getContext('2d'),
{
type: 'pie',
data: {
labels: {!! json_encode(array_keys($data['breakdown'])) !!},
datasets: [{
data: {!! json_encode(array_values($data['breakdown'])) !!},
backgroundColor: [
'#3498db', '#2ecc71', '#f39c12', '#e74c3c', '#9b59b6',
'#1abc9c', '#d35400', '#34495e', '#16a085', '#c0392b'
],
borderWidth: 1
}]
},
options: {
responsive: true,
maintainAspectRatio: false,
plugins: {
legend: {
position: 'right'
},
tooltip: {
callbacks: {
label: function(context) {
const label = context.label || '';
const value = context.raw || 0;
const total = context.dataset.data.reduce((a, b) => a + b, 0);
const percentage = Math.round((value / total) * 100);
return `${label}: ${value} (${percentage}%)`;
}
}
}
}
}
}
);

// Content Sentiment Chart
new Chart(
document.getElementById('contentSentimentChart').getContext('2d'),
{
type: 'bar',
data: {
labels: {!! json_encode(array_keys($data['sentiment_by_content'])) !!},
datasets: [{
label: 'Avg. Sentiment',
data: {!! json_encode(array_values($data['sentiment_by_content'])) !!},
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
min: -1,
max: 1
}
}
}
}
);

// Content Sources Chart
new Chart(
document.getElementById('contentSourcesChart').getContext('2d'),
{
type: 'bar',
data: {
labels: {!! json_encode(array_keys($data['sources_by_content'])) !!},
datasets: [
@foreach($data['top_sources'] as $source)
{
label: '{{ $source['name'] }}',
data: {!! json_encode(array_column($data['sources_by_content'], $source['key'])) !!},
backgroundColor: '{{ $source['color'] }}'
},
@endforeach
]
},
options: {
responsive: true,
maintainAspectRatio: false,
scales: {
x: {
stacked: true
},
y: {
stacked: true
}
}
}
}
);
@endsection