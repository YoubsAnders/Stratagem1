@extends('livewire.admin.reports.templates.base')

@section('content')
<div class="section">
    <div class="section-title">{{ __('reports.competitor_comparison') }}</div>
    <div class="chart-container">
        <canvas id="competitorComparisonChart"></canvas>
    </div>
</div>

<div class="section">
    <div class="section-title">{{ __('reports.competitor_metrics') }}</div>
    <table>
        <thead>
            <tr>
                <th>{{ __('reports.competitor') }}</th>
                <th>{{ __('reports.mentions') }}</th>
                <th>{{ __('reports.avg_sentiment') }}</th>
                <th>{{ __('reports.positive') }}</th>
                <th>{{ __('reports.neutral') }}</th>
                <th>{{ __('reports.negative') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data['competitors'] as $competitorId => $metrics)
            <tr>
                <td>{{ $metrics['name'] ?? __('reports.competitor_number', ['id' => $competitorId]) }}</td>
                <td>{{ number_format($metrics['total_mentions']) }}</td>
                <td>{{ number_format($metrics['average_sentiment'], 2) }}</td>
                <td>{{ number_format($metrics['sentiment_distribution']['positive'] ?? 0) }}</td>
                <td>{{ number_format($metrics['sentiment_distribution']['neutral'] ?? 0) }}</td>
                <td>{{ number_format($metrics['sentiment_distribution']['negative'] ?? 0) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="section">
    <div class="section-title">{{ __('reports.content_type_comparison') }}</div>
    <div class="chart-container">
        <canvas id="contentTypeComparisonChart"></canvas>
    </div>
</div>
@endsection

@section('charts')
// Competitor Comparison Chart
new Chart(
document.getElementById('competitorComparisonChart').getContext('2d'),
{
type: 'radar',
data: {
labels: ['Mentions', 'Avg. Sentiment', 'Positive %', 'Neutral %', 'Negative %'],
datasets: [
@foreach($data['competitors'] as $competitorId => $metrics)
{
label: '{{ $metrics['name'] ?? 'Competitor #'.$competitorId }}',
data: [
{{ $metrics['total_mentions'] }},
{{ $metrics['average_sentiment'] * 10 }}, // Scaled for radar chart
{{ ($metrics['sentiment_distribution']['positive'] / array_sum($metrics['sentiment_distribution'])) * 100 }},
{{ ($metrics['sentiment_distribution']['neutral'] / array_sum($metrics['sentiment_distribution'])) * 100 }},
{{ ($metrics['sentiment_distribution']['negative'] / array_sum($metrics['sentiment_distribution'])) * 100 }}
],
backgroundColor: 'rgba({{ rand(50,200) }}, {{ rand(50,200) }}, {{ rand(50,200) }}, 0.2)',
borderColor: 'rgb({{ rand(50,200) }}, {{ rand(50,200) }}, {{ rand(50,200) }})',
pointBackgroundColor: 'rgb({{ rand(50,200) }}, {{ rand(50,200) }}, {{ rand(50,200) }})',
pointBorderColor: '#fff',
pointHoverBackgroundColor: '#fff',
pointHoverBorderColor: 'rgb({{ rand(50,200) }}, {{ rand(50,200) }}, {{ rand(50,200) }})'
},
@endforeach
]
},
options: {
responsive: true,
maintainAspectRatio: false,
scales: {
r: {
angleLines: {
display: true
},
suggestedMin: 0
}
}
}
}
);

// Content Type Comparison Chart
new Chart(
document.getElementById('contentTypeComparisonChart').getContext('2d'),
{
type: 'bar',
data: {
labels: {!! json_encode(array_keys($data['competitors']->first()['content_types'] ?? [])) !!},
datasets: [
@foreach($data['competitors'] as $competitorId => $metrics)
{
label: '{{ $metrics['name'] ?? 'Competitor #'.$competitorId }}',
data: {!! json_encode(array_values($metrics['content_types'])) !!},
backgroundColor: 'rgba({{ rand(50,200) }}, {{ rand(50,200) }}, {{ rand(50,200) }}, 0.7)'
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
stacked: true,
beginAtZero: true
}
}
}
}
);
@endsection