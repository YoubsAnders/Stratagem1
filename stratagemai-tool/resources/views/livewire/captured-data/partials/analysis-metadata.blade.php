@if(isset($summary) && isset($analysisMetadata))
<div class="analysis-metadata mt-3">
    <div class="row g-3">
        <!-- Data Quality Score -->
        <div class="col-md-3">
            <div class="card border-0 bg-light">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="me-2">
                            @php
                                $qualityScore = $analysisMetadata['data_quality_score'] ?? 0;
                                $qualityClass = $qualityScore >= 0.8 ? 'text-success' : ($qualityScore >= 0.6 ? 'text-warning' : 'text-danger');
                                $qualityIcon = $qualityScore >= 0.8 ? 'check-circle' : ($qualityScore >= 0.6 ? 'exclamation-triangle' : 'times-circle');
                            @endphp
                            <i class="fas fa-{{ $qualityIcon }} {{ $qualityClass }}"></i>
                        </div>
                        <div>
                            <div class="small text-muted">{{ __('admin.data_quality') }}</div>
                            <div class="fw-bold">{{ number_format($qualityScore * 100, 0) }}%</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Records Analyzed -->
        <div class="col-md-3">
            <div class="card border-0 bg-light">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="me-2">
                            <i class="fas fa-database text-primary"></i>
                        </div>
                        <div>
                            <div class="small text-muted">{{ __('admin.records_analyzed') }}</div>
                            <div class="fw-bold">{{ $analysisMetadata['data_coverage']['total_records'] ?? 0 }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Time Span -->
        <div class="col-md-3">
            <div class="card border-0 bg-light">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="me-2">
                            <i class="fas fa-calendar text-info"></i>
                        </div>
                        <div>
                            <div class="small text-muted">{{ __('admin.time_span') }}</div>
                            <div class="fw-bold">{{ $analysisMetadata['data_coverage']['date_range']['span_days'] ?? 0 }} {{ __('admin.days') }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Analysis Type -->
        <div class="col-md-3">
            <div class="card border-0 bg-light">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="me-2">
                            <i class="fas fa-brain text-secondary"></i>
                        </div>
                        <div>
                            <div class="small text-muted">{{ __('admin.analysis_type') }}</div>
                            <div class="fw-bold small">{{ $systemPromptOptions[$analysisMetadata['analysis_type']] ?? __('admin.custom') }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recommendations Section -->
    @if(!empty($analysisMetadata['recommendations']))
    <div class="mt-3">
        <div class="card border-0 border-start border-primary border-4">
            <div class="card-body py-2">
                <h6 class="card-title mb-2">
                    <i class="fas fa-lightbulb text-warning me-1"></i>
                    {{ __('admin.optimization_recommendations') }}
                </h6>
                <ul class="mb-0 small">
                    @foreach($analysisMetadata['recommendations'] as $recommendation)
                    <li class="mb-1">{{ $recommendation }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
    @endif
</div>
@endif
