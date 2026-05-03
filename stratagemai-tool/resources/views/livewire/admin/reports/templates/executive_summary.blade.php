@extends('livewire.admin.reports.templates.base')

@section('content')
@php
$contentTypesArray = is_array($data['stats']['content_types'])
? $data['stats']['content_types']
: $data['stats']['content_types']->toArray();
@endphp
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-value">{{ number_format($data['stats']['total_mentions']) }}</div>
        <div class="stat-label">{{ __('reports.total_mentions') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ number_format($data['stats']['average_sentiment'], 2) }}</div>
        <div class="stat-label">{{ __('reports.average_sentiment') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ number_format($data['stats']['positive_percentage'] ?? 0, 1) }}%</div>
        <div class="stat-label">{{ __('reports.positive_mentions') }}</div>
    </div>
</div>

<div class="section">
    <div class="section-title">{{ __('reports.mentions_over_time') }}</div>
    <div class="chart-container">
        <canvas id="mentionsChart"></canvas>
    </div>
</div>

<div class="section">
    <div class="section-title">{{ __('reports.content_type_distribution') }}</div>
    <div class="chart-container" style="height: 300px;">
        <canvas id="contentTypeChart"></canvas>
    </div>
    <table>
        <thead>
            <tr>
                <th>{{ __('reports.content_type') }}</th>
                <th>{{ __('reports.count') }}</th>
                <th>{{ __('reports.percentage') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($contentTypesArray as $type => $count)
            <tr>
                <td>{{ ucfirst(str_replace('_', ' ', $type)) }}</td>
                <td>{{ number_format($count) }}</td>
                <td>{{ number_format(($count / $data['stats']['total_mentions']) * 100, 1) }}%</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

@if (!empty($data['stats']['sentiment_distribution']))
<div class="section">
    <div class="section-title">Sentiment Distribution</div>
    <div class="chart-container" style="height: 250px;">
        <canvas id="sentimentDistributionChart"></canvas>
    </div>
</div>
@endif
@endsection

@section('charts')
@php
// Defensive conversion for $data['trends']
$trendsArray = is_array($data['trends']) ? $data['trends'] : $data['trends']->toArray();

// Defensive conversion for content types
$contentTypesArray = is_array($data['stats']['content_types']) ? $data['stats']['content_types'] : $data['stats']['content_types']->toArray();
@endphp

// Mentions Trend Chart
new Chart(
document.getElementById('mentionsChart').getContext('2d'),
{
type: 'line',
data: {
labels: {!! json_encode(array_column($trendsArray, 'date')) !!},
datasets: [{
label: 'Daily Mentions',
data: {!! json_encode(array_column($trendsArray, 'value')) !!},
borderColor: '#3498db',
backgroundColor: 'rgba(52, 152, 219, 0.1)',
borderWidth: 2,
tension: 0.3,
fill: true,
pointBackgroundColor: '#3498db',
pointRadius: 3,
pointHoverRadius: 5
}]
},
options: {
responsive: true,
maintainAspectRatio: false,
plugins: {
tooltip: {
mode: 'index',
intersect: false
},
datalabels: {
display: false
}
},
scales: {
y: {
beginAtZero: true,
grid: {
drawBorder: false
}
},
x: {
grid: {
display: false
}
}
}
}
}
);

// Content Type Chart
new Chart(
document.getElementById('contentTypeChart').getContext('2d'),
{
type: 'doughnut',
data: {
labels: {!! json_encode(
array_map(function ($type) {
return ucfirst(str_replace('_', ' ', $type));
}, array_keys($contentTypesArray))
) !!},
datasets: [{
data: {!! json_encode(array_values($contentTypesArray)) !!},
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
datalabels: {
formatter: (value) => {
return Math.round(value / {!! array_sum($contentTypesArray) !!} * 100) + '%';
},
color: '#fff',
font: {
weight: 'bold'
}
},
legend: {
position: 'right',
labels: {
boxWidth: 12,
padding: 20
}
}
},
cutout: '65%'
}
}
);

// Sentiment Distribution Chart
@if (!empty($data['stats']['sentiment_distribution']))
new Chart(
document.getElementById('sentimentDistributionChart').getContext('2d'),
{
type: 'bar',
data: {
labels: ['Positive', 'Neutral', 'Negative'],
datasets: [{
data: [
{{ $data['stats']['sentiment_distribution']['positive'] ?? 0 }},
{{ $data['stats']['sentiment_distribution']['neutral'] ?? 0 }},
{{ $data['stats']['sentiment_distribution']['negative'] ?? 0 }}
],
backgroundColor: [
'#2ecc71', '#f39c12', '#e74c3c'
],
borderWidth: 0
}]
},
options: {
responsive: true,
maintainAspectRatio: false,
plugins: {
legend: {
display: false
},
datalabels: {
anchor: 'center',
align: 'center',
color: '#fff',
font: {
weight: 'bold'
}
}
},
scales: {
y: {
beginAtZero: true,
grid: {
drawBorder: false
}
},
x: {
grid: {
display: false
}
}
}
}
}
);
@endif
@endsection