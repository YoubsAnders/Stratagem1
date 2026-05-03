@props(['capturedData', 'keywords', 'competitors', 'sources', 'services', 'stats', 'isSuperAdmin'])

<div>
    {{-- Add a custom style for purple if not already in your CSS --}}
    @once
    @push('styles')
    <style>
        .text-purple {
            color: #800080;
            /* Or any other shade of purple */
        }
    </style>
    @endpush
    @endonce
    <div>
        <div wire:poll.5000ms="checkExportStatus"></div>
        <div wire:poll.30000ms="refreshStats"></div>
        <div class="container-fluid p-4 py-3">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h4 mb-1 text-dark fw-semibold">{{ __('captured_data.title') }}</h1>
                    <p class="text-muted mb-0">{{ __('captured_data.description') }}</p>
                </div>
                <div class="d-flex gap-2 align-items-center"> {{-- Added align-items-center here --}}
                    @can('captured_data.summarize')
                    <button class="btn btn-outline-success d-flex align-items-center gap-2"
                        onclick="Livewire.dispatch('openSummarizer')"
                        title="{{ __('admin.generate_ai_analysis_title') }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path>
                        </svg>
                        {{ __('admin.ai_analyze') }}
                    </button>
                    @endcan

                    @include('livewire.captured-data.partials.export-button')

                    @can('captured_data.bulk-actions')
                    <button
                        class="btn btn-outline-danger d-flex align-items-center gap-2"
                        wire:click.prevent="$dispatch('showConfirmation', {
                        title: '{{ __('admin.delete_selected_items') }}',
                        message: '{{ __('admin.delete_selected_items_confirmation') }}',
                        confirmText: '{{ __('admin.delete') }}',
                        confirmClass: 'btn-danger',
                        cancelText: '{{ __('admin.cancel') }}',
                        cancelClass: 'btn-light text-dark',
                        iconClass: 'text-danger icon-xs',
                        iconPath: 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                        action: 'bulkDelete',
                        parameters: [],
                    })"
                        title="{{ __('admin.delete_selected') }}"
                        @disabled(count($selectedItems)===0)>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                            </path>
                        </svg>
                        {{ __('admin.bulk_delete') }} ({{ count($selectedItems) }})
                    </button>
                    @endcan

                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    <div class="bg-primary bg-opacity-10 p-2 rounded">
                                        <svg class="text-primary" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 00-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                        </svg>
                                    </div>
                                </div>
                                <div>
                                    <div class="text-muted small">{{ __('captured_data.total_entries') }}</div>
                                    <div class="h4 mb-0 fw-bold">{{ $stats['total_display'] ?? '0' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    <div class="bg-success bg-opacity-10 p-2 rounded">
                                        <svg class="text-success" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                    </div>
                                </div>
                                <div>
                                    <div class="text-muted small">{{ __('admin.positive_sentiment') }}</div>
                                    {{-- These counts are based on the current page data, not filtered total --}}
                                    <div class="h4 mb-0 fw-bold">{{ $stats['positive_display'] ?? '0' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    <div class="bg-danger bg-opacity-10 p-2 rounded">
                                        <svg class="text-danger" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                        </svg>
                                    </div>
                                </div>
                                <div>
                                    <div class="text-muted small">{{ __('admin.negative_sentiment') }}</div>
                                    {{-- These counts are based on the current page data, not filtered total --}}
                                    <div class="h4 mb-0 fw-bold">{{ $stats['negative_display'] ?? '0' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    <div class="bg-info bg-opacity-10 p-2 rounded">
                                        <svg class="text-info" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                    </div>
                                </div>
                                <div>
                                    <div class="text-muted small">{{ __('admin.recent_24h') }}</div>
                                    {{-- These counts are based on the current page data, not filtered total --}}
                                    <div class="h4 mb-0 fw-bold">{{ $stats['recent_display'] ?? '0' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6 col-lg-{{ $isSuperAdmin ? '4' : '6' }}">
                            <label class="form-label small text-muted fw-medium">{{ __('captured_data.search') }}</label>
                            <div class="position-relative">
                                <svg class="position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                                {{-- Removed :disabled="exporting" from here --}}
                                <input type="text" class="form-control ps-5" placeholder="{{ __('captured_data.search_placeholder') }}"
                                    wire:model.live.debounce.500ms="search">
                            </div>
                        </div>
                        @if($isSuperAdmin)
                        <div class="col-12 col-md-6 col-lg-2">
                            <label class="form-label small text-muted fw-medium">{{ __('captured_data.service') }}</label>
                            {{-- Removed :disabled="exporting" from here --}}
                            <select class="form-select" wire:model.live="serviceFilter">
                                <option value="">{{ __('captured_data.all_services') }}</option>
                                @foreach ($services as $service)
                                <option value="{{ $service->id }}">{{ $service->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label small text-muted fw-medium">{{ __('captured_data.date_range') }}</label>
                            {{-- Removed :disabled="exporting" from here --}}
                            <select class="form-select" wire:model.live="dateRange">
                                <option value="1">{{ __('captured_data.today') }}</option>
                                <option value="7">{{ __('captured_data.last_7_days') }}</option>
                                <option value="30">{{ __('captured_data.last_30_days') }}</option>
                                <option value="90">{{ __('captured_data.last_3_months') }}</option>
                                <option value="all">{{ __('captured_data.all_time') }}</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label small text-muted fw-medium">{{ __('captured_data.sentiment') }}</label>
                            {{-- Removed :disabled="exporting" from here --}}
                            <select class="form-select" wire:model.live="sentimentFilter">
                                <option value="">{{ __('captured_data.all_sentiments') }}</option>
                                <option value="positive">{{ __('captured_data.positive') }}</option>
                                <option value="neutral">{{ __('captured_data.neutral') }}</option>
                                <option value="negative">{{ __('captured_data.negative') }}</option>
                            </select>
                        </div>

                    </div>
                    <div class="row g-3 mt-2 pb-3">
                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label small text-muted fw-medium">{{ __('captured_data.content_type') }}</label>
                            {{-- Removed :disabled="exporting" from here --}}
                            <select class="form-select" wire:model.live="contentTypeFilter">
                                <option value="">{{ __('captured_data.all_types') }}</option>
                                <option value="news_article">{{ __('captured_data.news_article') }}</option>
                                <option value="blog_post">{{ __('captured_data.blog_post') }}</option>
                                <option value="social_media">{{ __('captured_data.social_media') }}</option>
                                <option value="press_release">{{ __('captured_data.press_release') }}</option>
                                <option value="forum_post">{{ __('captured_data.forum_post') }}</option>
                                <option value="website_page">{{ __('captured_data.website_page') }}</option>
                                <option value="video">{{ __('captured_data.video') }}</option>
                                <option value="podcast">{{ __('captured_data.podcast') }}</option>
                                <option value="other">{{ __('captured_data.other') }}</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label small text-muted fw-medium">{{ __('admin.source') }}</label>
                            {{-- Removed :disabled="exporting" from here --}}
                            <select class="form-select" wire:model.live="sourceFilter">
                                <option value="">{{ __('admin.all_sources') }}</option>
                                @foreach($sources as $source)
                                <option value="{{ $source }}">{{ $source }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6 col-lg-2">
                            <label class="form-label small text-muted fw-medium">{{ __('admin.keyword_label') }}</label>
                            {{-- Removed :disabled="exporting" from here --}}
                            <select class="form-select" wire:model.live="keywordFilter">
                                <option value="">{{ __('admin.all_keywords') }}</option>
                                @foreach($keywords as $keyword)
                                <option value="{{ $keyword->id }}">{{ $keyword->phrase }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6 col-lg-2">
                            <label class="form-label small text-muted fw-medium">{{ __('admin.competitor_partner') }}</label>
                            {{-- Removed :disabled="exporting" from here --}}
                            <select class="form-select" wire:model.live="competitorFilter">
                                <option value="">{{ __('admin.all_entities') }}</option>
                                @foreach($competitors as $competitor)
                                <option value="{{ $competitor->id }}">{{ $competitor->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6 col-lg-2">
                            <label class="form-label small text-muted fw-medium">{{ __('admin.per_page') }}</label>
                            {{-- Removed :disabled="exporting" from here --}}
                            <select class="form-select" wire:model.live="perPage">
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                                <option value="20">20</option>
                                <option value="30">30</option>
                                <option value="50">50</option>
                                <option value="75">75</option>
                                <option value="100">100</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-4 px-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <h5 class="card-title mb-0">{{ __('admin.captured_data_list') }}</h5>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="position:relative;">
                        <!-- <div wire:loading.delay wire:target="search,dateRange,sentimentFilter,contentTypeFilter,sourceFilter,keywordFilter,competitorFilter,serviceFilter,perPage,sortBy,selectAll,selectedItems,gotoPage,nextPage,previousPage,delete,bulkDelete,showDetails" style="position:absolute;top:0;left:0;width:100%;height:100%;z-index:1000;background:rgba(255,255,255,0.8);display:flex;align-items:center;justify-content:center;border-radius:8px;">
                        <div class="d-flex flex-column align-items-center">
                            <div class="spinner-border text-primary mb-2" role="status">
                                <span class="visually-hidden">{{ __('admin.loading') }}</span>
                            </div>
                            <small class="text-muted">{{ __('admin.loading_captured_data') }}</small>
                        </div>
                    </div> -->
                        <table class="table table-hover  table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    {{-- Select All Checkbox --}}
                                    <th class="border-0 px-4 py-3 text-muted fw-medium" style="width: 30px;">
                                        {{-- Removed :disabled="exporting" from here --}}
                                        <input type="checkbox" wire:model.live="selectAll" class="form-check-input">
                                    </th>
                                    <th class="border-0 px-4 py-3 text-muted fw-medium" style="width: auto;">
                                        <div class="d-flex align-items-center gap-2">
                                            <a href="#" wire:click.prevent="sortBy('title')" class="text-decoration-none text-dark fw-medium">
                                                {{ __('admin.content_details') }}
                                                @if($sortBy === 'title')
                                                <svg class="ms-1" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M{{ $sortDirection === 'asc' ? '7 14l5-5 5 5' : '7 10l5 5 5-5' }}"></path>
                                                </svg>
                                                @endif
                                            </a>
                                        </div>
                                    </th>
                                    <th class="border-0 px-4 py-3 text-muted fw-medium" style="width: 15%;">{{ __('captured_data.entity') }}</th>
                                    <th class="border-0 px-4 py-3 text-muted fw-medium" style="width: 15%;">{{ __('captured_data.sentiment') }}</th>
                                    <th class="border-0 px-4 py-3 text-muted fw-medium" style="width: 5%;">{{ __('captured_data.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($capturedData as $capture)
                                @php
                                // Content type color
                                $contentTypeColors = [
                                'news_article' => 'rgba(13, 110, 253, 0.1)',
                                'social_media' => 'rgba(13, 202, 240, 0.1)',
                                'press_release' => 'rgba(255, 193, 7, 0.1)',
                                'blog_post' => 'rgba(25, 135, 84, 0.1)',
                                'forum_post' => 'rgba(220, 53, 69, 0.1)',
                                'website_page' => 'rgba(108, 117, 125, 0.1)',
                                'video' => 'rgba(255, 0, 0, 0.1)',
                                'podcast' => 'rgba(128, 0, 128, 0.1)',
                                ];
                                $contentTypeColor = $contentTypeColors[$capture->content_type] ?? 'rgba(108, 117, 125, 0.1)';

                                // Competitor/Partner color
                                $entityColor = ($capture->monitorable && $capture->monitorable_type === 'App\\Models\\Competitor')
                                ? ($capture->monitorable->relationship_type === 'competitor' ? 'rgba(220, 53, 69, 0.1)' : 'rgba(25, 135, 84, 0.1)')
                                : '';

                                // Sentiment color
                                $sentimentColors = [
                                'positive' => 'rgba(25, 135, 84, 0.1)',
                                'negative' => 'rgba(220, 53, 69, 0.1)',
                                ];
                                $sentimentColor = $sentimentColors[$capture->sentiment] ?? 'rgba(108, 117, 125, 0.1)';
                                @endphp
                                <tr class="border-bottom border-opacity-25">
                                    {{-- Individual Item Checkbox --}}
                                    <td class="px-3 py-3">
                                        {{-- Removed :disabled="exporting" from here --}}
                                        <input type="checkbox" wire:model.live="selectedItems" value="{{ $capture->id }}" class="form-check-input">
                                    </td>
                                    <td class="px-3 py-3">
                                        <div class="d-flex align-items-start gap-3">
                                            <div class="flex-shrink-0">
                                                <div class="rounded-circle p-2 d-flex align-items-center justify-content-center"
                                                    style="width: 40px; height: 40px; background-color: {!! $contentTypeColor !!}">
                                                    {{-- Updated icons to match schema enums --}}
                                                    @switch($capture->content_type)
                                                    @case('news_article')
                                                    <svg width="18" height="18" fill="currentColor" class="text-primary" viewBox="0 0 24 24">
                                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6z"></path>
                                                        <path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"></path>
                                                    </svg>
                                                    @break
                                                    @case('social_media')
                                                    <svg width="18" height="18" fill="currentColor" class="text-info" viewBox="0 0 24 24">
                                                        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
                                                    </svg>
                                                    @break
                                                    @case('press_release')
                                                    <svg width="18" height="18" fill="currentColor" class="text-warning" viewBox="0 0 24 24">
                                                        <path d="M3 11l18-9v18l-18-9z"></path>
                                                        <path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"></path>
                                                    </svg>
                                                    @break
                                                    @case('blog_post')
                                                    <svg width="18" height="18" fill="currentColor" class="text-success" viewBox="0 0 24 24">
                                                        <path d="M19 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2z"></path>
                                                        <path d="M9 9h6M9 13h6M9 17h3"></path>
                                                    </svg>
                                                    @break
                                                    @case('forum_post')
                                                    <svg width="18" height="18" fill="currentColor" class="text-danger" viewBox="0 0 24 24">
                                                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                                    </svg>
                                                    @break
                                                    @case('website_page')
                                                    <svg width="18" height="18" fill="currentColor" class="text-muted" viewBox="0 0 24 24">
                                                        <path d="M10 12.5h-.01M14 12.5h-.01M10 16.5h-.01M14 16.5h-.01M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z"></path>
                                                        <path d="M2 12s3-10 10-10 10 10 10 10-3 10-10 10-10-10-10-10z"></path>
                                                    </svg>
                                                    @break
                                                    @case('video')
                                                    <svg width="18" height="18" fill="currentColor" class="text-danger" viewBox="0 0 24 24">
                                                        <path d="M22 16.5V7.5a2.5 2.5 0 0 0-2.5-2.5h-15A2.5 2.5 0 0 0 2 7.5v9A2.5 2.5 0 0 0 4.5 19h15a2.5 2.5 0 0 0 2.5-2.5z"></path>
                                                        <path d="M10 8l6 4-6 4V8z"></path>
                                                    </svg>
                                                    @break
                                                    @case('podcast')
                                                    <svg width="18" height="18" fill="currentColor" class="text-purple" viewBox="0 0 24 24">
                                                        <path d="M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z"></path>
                                                        <path d="M9 12H7a2 2 0 0 1 0-4h2v4zm8 0h-2V8h2a2 2 0 0 1 0 4z"></path>
                                                    </svg>
                                                    @break
                                                    @default
                                                    <svg width="18" height="18" fill="currentColor" class="text-muted" viewBox="0 0 24 24">
                                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6z"></path>
                                                        <path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"></path>
                                                    </svg>
                                                    @endswitch
                                                </div>
                                            </div>

                                            <div class="flex-grow-1 min-w-0">
                                                <div class="d-flex align-items-start justify-content-between">
                                                    <div class="flex-grow-1 min-w-0">
                                                        <h6 class="mb-1 fw-semibold text-dark lh-base">{{ Str::limit($capture->title ?: __('admin.no_title_available_short'), 85) }}</h6>
                                                        <p class="text-muted small mb-2 lh-sm">{{ Str::limit($capture->summary, 140) }}</p>

                                                        <div class="d-flex flex-wrap gap-2 align-items-center">
                                                            <span class="badge bg-light text-dark border border-opacity-25 rounded-pill px-2 py-1 small">
                                                                {{ ucfirst(str_replace('_', ' ', $capture->content_type)) }}
                                                            </span>
                                                            @if($capture->monitorable && $capture->monitorable_type === 'App\Models\Keyword')
                                                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill px-2 py-1 small">
                                                                <svg width="12" height="12" fill="currentColor" viewBox="0 0 24 24" class="me-1">
                                                                    <path d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                                                </svg>
                                                                {{ $capture->monitorable->phrase }}
                                                            </span>
                                                            @endif

                                                            @if($capture->link_to_source)
                                                            <a href="{{ $capture->link_to_source }}" target="_blank" class="text-decoration-none text-primary small fw-medium">
                                                                <svg width="12" height="12" fill="currentColor" viewBox="0 0 24 24" class="me-1">
                                                                    <path d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                                                                </svg>
                                                                {{ Str::limit($capture->source, 25) }}
                                                            </a>
                                                            @else
                                                            <span class="text-muted small">{{ Str::limit($capture->source, 25) }}</span>
                                                            @endif

                                                            @if($capture->source_location)
                                                            <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 rounded-pill px-2 py-1 small">
                                                                <svg width="12" height="12" fill="currentColor" viewBox="0 0 24 24" class="me-1">
                                                                    <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"></path>
                                                                </svg>
                                                                {{ $capture->source_location }}
                                                            </span>
                                                            @endif

                                                            <span class="text-muted small d-flex align-items-center">
                                                                <svg width="12" height="12" fill="currentColor" viewBox="0 0 24 24" class="me-1">
                                                                    <circle cx="12" cy="12" r="10"></circle>
                                                                    <path d="M12 6v6l4 2"></path>
                                                                </svg>
                                                                {{ $capture->formatted_date_captured }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-3 py-3">
                                        @if($capture->monitorable && $capture->monitorable_type === 'App\\Models\\Competitor')
                                        <div class="d-flex align-items-center text-muted">
                                            <svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24" class="me-2">
                                                @if($capture->monitorable->relationship_type === 'competitor')
                                                <path d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                                @else
                                                <path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                                @endif
                                            </svg>
                                            <div>
                                                <div class="small fw-medium">{{ __('admin.competitor') }}</div>
                                                <div class="small text-muted">{{ $capture->monitorable->name }}</div>
                                            </div>
                                        </div>
                                        @elseif($capture->monitorable && $capture->monitorable_type === 'App\\Models\\Keyword')
                                        <div class="d-flex align-items-center text-muted">
                                            <svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24" class="me-2">
                                                <path d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                            </svg>
                                            <div>
                                                <div class="small fw-medium">{{ __('admin.keyword_match') }}</div>
                                                <div class="small text-muted">{{ $capture->monitorable->phrase }}</div>
                                            </div>
                                        </div>
                                        @else
                                        <div class="d-flex align-items-center text-muted">
                                            <svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24" class="me-2">
                                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"></path>
                                            </svg>
                                            <div>
                                                <div class="small fw-medium">{{ __('admin.general_content') }}</div>
                                                <div class="small text-muted">{{ __('admin.no_specific_entity') }}</div>
                                            </div>
                                        </div>
                                        @endif
                                    </td>

                                    <td class="px-3 py-3">
                                        @if($capture->sentiment)
                                        <div class="d-flex align-items-center">
                                            <div class="me-2">
                                                <div class="rounded-circle p-1 d-flex align-items-center justify-content-center"
                                                    style="width: 28px; height: 28px; background-color: {!! $sentimentColor !!}">
                                                    @switch($capture->sentiment)
                                                    @case('positive')
                                                    <svg width="16" height="16" fill="currentColor" class="text-success" viewBox="0 0 24 24">
                                                        <circle cx="12" cy="12" r="10"></circle>
                                                        <path d="M8 14s1.5 2 4 2 4-2 4-2M9 9h.01M15 9h.01"></path>
                                                    </svg>
                                                    @break
                                                    @case('negative')
                                                    <svg width="16" height="16" fill="currentColor" class="text-danger" viewBox="0 0 24 24">
                                                        <circle cx="12" cy="12" r="10"></circle>
                                                        <path d="M16 16s-1.5-2-4-2-4 2-4 2M9 9h.01M15 9h.01"></path>
                                                    </svg>
                                                    @break
                                                    @default
                                                    <svg width="16" height="16" fill="currentColor" class="text-muted" viewBox="0 0 24 24">
                                                        <circle cx="12" cy="12" r="10"></circle>
                                                        <line x1="8" y1="15" x2="16" y2="15"></line>
                                                        <path d="M9 9h.01M15 9h.01"></path>
                                                    </svg>
                                                    @endswitch
                                                </div>
                                            </div>
                                            <div>
                                                <div class="fw-medium text-dark small">{{ ucfirst($capture->sentiment) }}</div>
                                                <div class="text-muted small">{{ __('admin.sentiment') }}</div>
                                            </div>
                                        </div>
                                        @else
                                        <div class="text-muted small text-center">{{ __('admin.no_analysis') }}</div>
                                        @endif
                                    </td>

                                    @canany(['captured_data.edit', 'captured_data.delete'])
                                    <td class="px-3 py-3 ">
                                        <div class="d-flex align-items-center justify-content-center gap-1">
                                            @can('captured_data.edit')
                                            {{-- Removed :disabled="exporting" from here --}}
                                            <button class="btn btn-link p-0 text-muted" wire:click="showDetails('{{ $capture->id }}')" title="{{ __('admin.view_details') }}">
                                                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                </svg>
                                            </button>
                                            @endcan
                                            @can('captured_data.delete')
                                            {{-- Removed :disabled="exporting" from here --}}
                                            <button class="btn btn-link p-0 text-danger" wire:click.prevent="$dispatch('showConfirmation', {
                                                title: '{{ __('admin.delete_captured_data') }}',
                                                message: '{{ __('admin.delete_captured_data_confirmation') }}',
                                                confirmText: '{{ __('admin.delete') }}',
                                                confirmClass: 'btn-danger',
                                                cancelText: '{{ __('admin.cancel') }}',
                                                cancelClass: 'btn-light text-dark',
                                                iconClass: 'text-danger icon-xs',
                                                iconPath: 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                                                action: 'delete',
                                                parameters: ['{{$capture->id}}'],
                                            })" title="{{ __('admin.delete') }}">
                                                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                            </button>
                                            @endcan
                                        </div>
                                    </td>
                                    @endcanany
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center py-5">
                                        <div class="text-muted">
                                            <svg class="mb-3" width="48" height="48" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                                            </svg>
                                            <p class="mb-0">No captured data found.</p>
                                            <small class="text-muted">{{ __('admin.try_adjusting_search_criteria') }}</small>
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($capturedData->hasPages())
                    <div class="card-footer bg-white border-top">
                        {{ $capturedData->links() }}
                    </div>
                    @endif
                </div>
            </div>
            @include('livewire.captured-data.partials.detail-modal')
            @livewire(\App\Livewire\CapturedData\Summarizer::class, ['keywordFilter' => $keywordFilter, 'competitorFilter' => $competitorFilter, 'dateRange' => $dateRange])
        </div>
    </div>

    <script>
        document.addEventListener('livewire:initialized', function() {
            window.livewire.on('dateRangeChanged', function(range) {
                if (['all', '90'].includes(range)) {
                    const warningMessage = "{{ __('admin.loading_large_date_range_warning') }}";
                    if (!window.confirm(warningMessage)) {
                        window.livewire.emit('revertDateRange');
                    }
                }
            });
        });
    </script>
</div>