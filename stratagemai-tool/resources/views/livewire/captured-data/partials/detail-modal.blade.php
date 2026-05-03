<!-- Captured Data Detail Modal -->
@if($showDetailModal && $selectedCapture)
<div class="modal-backdrop-right" wire:click="closeDetailModal"></div>
<div class="modal-right-slide show" style="max-width: 1000px; width: 100%;">
    <div class="modal-header">
        <div>
            <h5 class="modal-title">{{ __('captured_data.captured_data_details') }}</h5>
            <p class="modal-subtitle mb-0">{{ __('captured_data.view_detailed_information') }}</p>
        </div>
        <button type="button" class="btn-close" wire:click="closeDetailModal">
            <svg xmlns="http://www.w3.org/2000/svg" class="text-white" width="34" height="34" fill="currentColor" viewBox="0 0 34 34" aria-hidden="true" focusable="false">
                <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z" />
            </svg>
        </button>
    </div>
    <div class="modal-body">
        <div class="row">
            <div class="col-md-8">
                <!-- Competitor/Keyword Information -->
                @if($selectedCapture->monitorable)
                <div class="mb-4">
                    <div class="d-flex align-items-center gap-3">
                        @if($selectedCapture->monitorable_type === 'App\\Models\\Competitor')
                        <div class="d-flex align-items-center">
                            <div class="me-2">
                                <div class="rounded-circle p-2 d-flex align-items-center justify-content-center"
                                    style="width: 32px; height: 32px; background-color: {{ $selectedCapture->monitorable->relationship_type === 'competitor' ? 'rgba(220, 53, 69, 0.1)' : 'rgba(25, 135, 84, 0.1)' }}">
                                    <svg width="16" height="16" fill="currentColor" class="text-{{ $selectedCapture->monitorable->relationship_type === 'competitor' ? 'danger' : 'success' }}" viewBox="0 0 24 24">
                                        @if($selectedCapture->monitorable->relationship_type === 'competitor')
                                        <path d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                        @else
                                        <path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                        @endif
                                    </svg>
                                </div>
                            </div>
                            <div>
                                <div class="fw-semibold text-dark">{{ $selectedCapture->monitorable->name }}</div>
                                <div class="text-muted small">{{ ucfirst($selectedCapture->monitorable->relationship_type) }}</div>
                            </div>
                        </div>
                        @elseif($selectedCapture->monitorable_type === 'App\\Models\\Keyword')
                        <div class="d-flex align-items-center">
                            <div class="me-2">
                                <div class="rounded-circle p-2 d-flex align-items-center justify-content-center"
                                    style="width: 32px; height: 32px; background-color: rgba(13, 110, 253, 0.1)">
                                    <svg width="16" height="16" fill="currentColor" class="text-primary" viewBox="0 0 24 24">
                                        <path d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                    </svg>
                                </div>
                            </div>
                            <div>
                                <div class="fw-semibold text-dark">{{ $selectedCapture->monitorable->phrase }}</div>
                                <div class="text-muted small">{{ __('admin.keyword_match') }}</div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
                @endif

                <!-- Title and Summary -->
                <div class="mb-4">
                    <h6>{{__('admin.title') }}</h6>
                    <p class="text-muted">{{ $selectedCapture->summary }}</p>
                </div>

                <!-- Content Excerpt -->
                @if($selectedCapture->original_content_excerpt)
                <div class="mb-4">
                    <h6>{{ __('admin.content_excerpt') }}</h6>
                    <div class="bg-light p-3 rounded">
                        {!! nl2br(e($selectedCapture->original_content_excerpt)) !!}
                    </div>
                </div>
                @endif

                <!-- Full Content -->
                @if($selectedCapture->full_content)
                <div class="mb-4">
                    <h6>{{ __('admin.full_content') }}</h6>
                    <div class="bg-light p-3 rounded" style="max-height: 400px; overflow-y: auto;">
                        {!! nl2br(e($selectedCapture->full_content)) !!}
                    </div>
                </div>
                @endif

                <!-- Key Entities -->
                @if($selectedCapture->key_entities)
                <div class="mb-4">
                    <h6>{{ __('admin.key_entities') }}</h6>
                    <div class="d-flex flex-wrap gap-2">
                        @php
                        $keyEntities = is_string($selectedCapture->key_entities)
                        ? json_decode($selectedCapture->key_entities, true)
                        : $selectedCapture->key_entities;
                        @endphp
                        @if(is_array($keyEntities) && !empty($keyEntities))
                        @foreach($keyEntities as $entity)
                        <span class="badge bg-info">{{ $entity }}</span>
                        @endforeach
                        @else
                        <span class="text-muted">{{ __('admin.no_entities_found') }}</span>
                        @endif
                    </div>
                </div>
                @endif

                <!-- Topic Tags -->
                @if($selectedCapture->topic_tags)
                <div class="mb-4">
                    <h6>{{ __('admin.topic_tags') }}</h6>
                    <div class="d-flex flex-wrap gap-2">
                        @php
                        $topicTags = is_string($selectedCapture->topic_tags)
                        ? json_decode($selectedCapture->topic_tags, true)
                        : $selectedCapture->topic_tags;
                        @endphp
                        @if(is_array($topicTags) && !empty($topicTags))
                        @foreach($topicTags as $tag)
                        <span class="badge bg-secondary">{{ $tag }}</span>
                        @endforeach
                        @else
                        <span class="text-muted">{{ __('admin.no_topics_found') }}</span>
                        @endif
                    </div>
                </div>
                @endif

                <!-- Geographic Focus -->
                @if($selectedCapture->geographic_focus)
                <div class="mb-4">
                    <h6>{{ __('admin.geographic_focus') }}</h6>
                    <div class="d-flex flex-wrap gap-2">
                        @php
                        $geographicFocus = is_string($selectedCapture->geographic_focus)
                        ? json_decode($selectedCapture->geographic_focus, true)
                        : $selectedCapture->geographic_focus;
                        @endphp
                        @if(is_array($geographicFocus) && !empty($geographicFocus))
                        @foreach($geographicFocus as $location)
                        <span class="badge bg-warning text-dark">
                            <i class="bi bi-geo-alt me-1"></i>{{ $location }}
                        </span>
                        @endforeach
                        @else
                        <span class="text-muted">{{ __('admin.no_geographic_focus') }}</span>
                        @endif
                    </div>
                </div>
                @endif

                <!-- Source Location -->
                @if($selectedCapture->source_location)
                <div class="mb-4">
                    <h6>{{ __('captured_data.source_location') }}</h6>
                    <div class="d-flex flex-wrap gap-2 justify-content-start align-items-center">
                        <small class="text-muted d-block small">
                            <i class="bi bi-info-circle me-1"></i>{{ __('captured_data.publisher_location') }}
                        </small>
                        <span class="badge bg-primary text-white">
                            <i class="bi bi-globe me-1"></i>{{ $selectedCapture->source_location }}
                        </span>
                    </div>

                </div>
                @endif

                <!-- Crawl Metadata -->
                @if($selectedCapture->crawl_metadata)
                <div class="mb-4">
                    <h6>{{ __('admin.crawl_data') }}</h6>
                    <details class="small">
                        <summary class="text-primary" style="cursor: pointer;">{{ __('admin.view_technical_details') }}</summary>
                        @php
                        $crawlMetadata = is_string($selectedCapture->crawl_metadata)
                        ? json_decode($selectedCapture->crawl_metadata, true)
                        : $selectedCapture->crawl_metadata;
                        @endphp
                        <pre class="bg-light p-2 rounded mt-2" style="font-size: 0.75rem; max-height: 150px; overflow-y: auto;">{{ json_encode($crawlMetadata, JSON_PRETTY_PRINT) }}</pre>
                    </details>
                </div>
                @endif
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-title">{{ __('admin.content_metadata') }}</h6>

                        <!-- Source Information -->
                        <div class="mb-3">
                            <strong>{{ __('admin.source') }}:</strong><br>
                            @if($selectedCapture->link_to_source)
                            <a href="{{ $selectedCapture->link_to_source }}" target="_blank" class="text-decoration-none">
                                {{ $selectedCapture->source }}
                                <i class="bi bi-arrow-up-right-square ms-1"></i>
                            </a>
                            @else
                            {{ $selectedCapture->source }}
                            @endif
                        </div>

                        <!-- Content Type -->
                        <div class="mb-3">
                            <strong>{{ __('admin.content_type') }}:</strong><br>
                            <span class="badge bg-primary-subtle text-primary">{{ ucwords(str_replace('_', ' ', $selectedCapture->content_type)) }}</span>
                        </div>

                        <!-- Language -->
                        <div class="mb-3">
                            <strong>{{ __('admin.language') }}:</strong><br>
                            <span class="badge bg-light text-dark">{{ strtoupper($selectedCapture->language) }}</span>
                        </div>

                        <!-- Source Location -->
                        @if($selectedCapture->source_location)
                        <div class="mb-3">
                            <strong>{{ __('captured_data.source_location') }}:</strong><br>
                            <span class="badge bg-primary text-white">
                                <i class="bi bi-globe me-1"></i>{{ $selectedCapture->source_location }}
                            </span>
                        </div>
                        @endif

                        <!-- Sentiment Analysis -->
                        @if($selectedCapture->sentiment)
                        <div class="mb-3">
                            <strong>{{ __('admin.sentiment') }}:</strong><br>
                            <span class="badge bg-{{ $selectedCapture->sentiment === 'positive' ? 'success' : ($selectedCapture->sentiment === 'negative' ? 'danger' : 'secondary') }}">
                                {{ ucfirst($selectedCapture->sentiment) }}
                            </span>
                            @if($selectedCapture->sentiment_score)
                            <small class="text-muted d-block mt-1">{{ __('admin.score') }}: {{ number_format($selectedCapture->sentiment_score, 3) }}</small>
                            @endif
                        </div>
                        @endif

                        <!-- Processing Status -->
                        <div class="mb-3">
                            <strong>{{ __('captured_data.processing_status') }}:</strong><br>
                            <span class="badge bg-{{ $selectedCapture->is_processed ? 'success' : 'warning' }}">
                                {{ $selectedCapture->is_processed ? __('app.processed') : __('app.pending') }}
                            </span>
                        </div>

                        <!-- Dates -->
                        <div class="mb-3">
                            <strong>{{ __('admin.date_published') }}:</strong><br>
                            <small class="text-muted">
                                {{ $selectedCapture->date_published ? $selectedCapture->date_published->format('M j, Y g:i A') : __('admin.not_specified') }}
                            </small>
                        </div>

                        <div class="mb-3">
                            <strong>{{ __('admin.date_captured') }}:</strong><br>
                            <small class="text-muted">{{ $selectedCapture->date_captured->format('M j, Y g:i A') }}</small>
                        </div>

                        <!-- Content Hash -->
                        @if($selectedCapture->content_hash)
                        <div class="mb-3">
                            <strong>{{ __('admin.content_hash') }}:</strong><br>
                            <code class="small">{{ substr($selectedCapture->content_hash, 0, 16) }}...</code>
                        </div>
                        @endif

                        <!-- S3 URL -->
                        @if($selectedCapture->original_content_s3_url)
                        <div class="mb-3">
                            <strong>{{ __('admin.archived_content') }}:</strong><br>
                            <a href="{{ $selectedCapture->original_content_s3_url }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-cloud-download me-1"></i>{{ __('admin.download') }}
                            </a>
                        </div>
                        @endif

                        <!-- Service Information -->
                        @if($selectedCapture->service_id && $selectedCapture->service)
                        <div class="mb-3">
                            <strong>{{ __('admin.captured_by_service') }}:</strong><br>
                            {{ $selectedCapture->service->name ?? __('admin.unknown_service') }}
                        </div>
                        @endif

                        <!-- Monitorable Information -->
                        <div class="mb-3">
                            <strong>{{ __('admin.monitoring_target') }}:</strong><br>
                            <small class="text-muted">
                                {{ ucfirst(str_replace('_', ' ', class_basename($selectedCapture->monitorable_type))) }}
                            </small>
                        </div>


                        <!-- Timestamps -->
                        <div class="mb-0">
                            <strong>{{ __('admin.record_info') }}:</strong><br>
                            <small class="text-muted">
                                {{ __('admin.created') }}: {{ $selectedCapture->created_at->format('M j, Y g:i A') }}<br>
                                {{ __('admin.updated') }}: {{ $selectedCapture->updated_at->format('M j, Y g:i A') }}
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-light mx-3" wire:click="closeDetailModal">{{ __('admin.close') }}</button>
        @if($selectedCapture->link_to_source)
        <a href="{{ $selectedCapture->link_to_source }}" target="_blank" class="btn btn-primary">
            <i class="bi bi-arrow-up-right-square me-2"></i>{{ __('admin.view_source') }}
        </a>
        @endif
        @if($selectedCapture->original_content_s3_url)
        <a href="{{ $selectedCapture->original_content_s3_url }}" target="_blank" class="btn btn-outline-secondary">
            <i class="bi bi-cloud-download me-2"></i>{{ __('admin.download_original') }}
        </a>
        @endif
    </div>
</div>
@endif