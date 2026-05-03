<div class="container-fluid p-4 py-3">
    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h4 text-dark fw-bold mb-1">{{ __('app.keywords') }}</h1>
            <p class="text-muted small mb-0">{{ __('admin.keywords_description') }}</p>
        </div>
        <div class="d-flex gap-2">
            @if(count($selectedKeywords) > 1)
            <div class="d-flex align-items-center gap-2">
                @can('keyword.crawl')
                <button class="btn btn-success d-flex align-items-center gap-1" wire:click="startBulkCrawl">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9v-9m0-9v9"></path>
                    </svg>
                    Crawl Selected ({{ count($selectedKeywords) }})
                </button>
                @endcan
                <button class="btn btn-outline-secondary " wire:click="clearSelection">
                    Clear
                </button>
            </div>
            @endif
            @can('keyword.create')
            <button class="btn btn-primary d-flex align-items-center gap-2 px-3 py-2 fw-semibold" wire:click="openModal">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                </svg>
                {{ __('admin.add_new') }}
            </button>
            @endcan
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-primary bg-opacity-10 p-2 rounded">
                                <svg class="text-primary" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.total_keywords') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ is_array($keywords) ? count($keywords) : ($keywords->total() ?? 0) }}</div>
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
                            <div class="text-muted small">{{ __('admin.active_keywords') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $keywords->where('is_active', true)->count() }}</div>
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.categories') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $categories->count() }}</div>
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
                            <div class="bg-warning bg-opacity-10 p-2 rounded">
                                <svg class="text-warning" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.inactive_keywords') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $keywords->where('is_active', false)->count() }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6 col-lg-{{ $isSuperAdmin ? '4' : '6' }}">
                    <label class="form-label small text-muted fw-medium">{{ __('admin.search') }}</label>
                    <div class="position-relative">
                        <svg class="position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <input type="text" class="form-control ps-5" placeholder="{{ __('admin.search_keywords') }}"
                            wire:model.live.debounce.500ms="search">
                    </div>
                </div>
                @if($isSuperAdmin)
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label small text-muted fw-medium">{{ __('admin.service') }}</label>
                    <select class="form-select" wire:model.live="serviceFilter">
                        <option value="">{{ __('admin.all_services') }}</option>
                        @foreach ($services as $service)
                        <option value="{{ $service->id }}">{{ $service->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label small text-muted fw-medium">{{ __('admin.category') }}</label>
                    <select class="form-select" wire:model.live="categoryFilter">
                        <option value="">{{ __('admin.all_categories') }}</option>
                        @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label small text-muted fw-medium">{{ __('admin.status') }}</label>
                    <select class="form-select" wire:model.live="statusFilter">
                        <option value="">{{ __('admin.all_statuses') }}</option>
                        <option value="1">{{ __('admin.active') }}</option>
                        <option value="0">{{ __('admin.inactive') }}</option>
                    </select>
                </div>
                <div class="col-12 col-lg-2">
                    <label class="form-label small text-muted fw-medium">{{ __('admin.per_page') }}</label>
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

    <!-- Main Table Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom">
            <div class="d-flex justify-content-between align-items-center py-2">
                <h5 class="card-title mb-0">{{ __('admin.keywords_list') }}</h5>
                <small class="text-muted">{{ $keywords->total() }} {{ __('admin.total_keywords_lower') }}</small>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">
                                <input type="checkbox" class="form-check-input" wire:click="toggleSelectAll" 
                                       @if(count(array_intersect($selectedKeywords, $keywords->pluck('id')->toArray())) === count($keywords) && count($keywords) > 0) checked @endif>
                            </th>
                            <th class="border-0 px-4 py-3">
                                <div class="d-flex align-items-center gap-2">
                                    <a href="#" wire:click.prevent="sortBy('phrase')" class="text-decoration-none text-dark fw-medium">
                                        {{ __('admin.keyword_phrase') }}
                                        @if($sortBy === 'phrase')
                                        <svg class="ms-1" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M{{ $sortDirection === 'asc' ? '7 14l5-5 5 5' : '7 10l5 5 5-5' }}"></path>
                                        </svg>
                                        @endif
                                    </a>
                                </div>
                            </th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.category') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.status') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.crawl_info') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.created') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody wire:key="keyword-table-body-{{ $sortBy }}-{{ $sortDirection }}-{{ $keywords->currentPage() }}">
                        @forelse ($keywords as $keyword)
                        <tr class="border-bottom border-opacity-25" wire:key="keyword-{{ $keyword->id }}">
                            <td class="px-4 py-3">
                                <input type="checkbox" class="form-check-input" 
                                       wire:model.live="selectedKeywords"
                                       value="{{ $keyword->id }}">
                            </td>
                            <td class="px-4 py-3">
                                <div class="fw-medium text-dark">{{ $keyword->phrase }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge bg-info bg-opacity-10 text-dark border border-info border-opacity-25">{{ $keyword->category->name ?? __('admin.uncategorized') }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge bg-{{ $keyword->is_active ? 'success' : 'danger' }} bg-opacity-10 text-{{ $keyword->is_active ? 'success' : 'danger' }} border border-{{ $keyword->is_active ? 'success' : 'danger' }} border-opacity-25">
                                    {{ $keyword->is_active ? __('admin.active') : __('admin.inactive') }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                @php
                                    $statusColors = [
                                        'pending' => 'warning',
                                        'in_progress' => 'info',
                                        'completed' => 'success',
                                        'failed' => 'danger',
                                        'disabled' => 'secondary'
                                    ];
                                    $statusColor = $statusColors[$keyword->crawl_status ?? 'pending'] ?? 'secondary';
                                @endphp
                                <div class="d-flex flex-column gap-1">
                                    <div class="d-flex align-items-center gap-1">
                                        <span class="text-muted small">Status:</span>
                                        <span class="badge bg-{{ $statusColor }} bg-opacity-10 text-{{ $statusColor }} border border-{{ $statusColor }} border-opacity-25">
                                            {{ ucfirst($keyword->crawl_status ?? 'pending') }}
                                        </span>
                                    </div>
                                    <div class="d-flex align-items-center gap-1">
                                        <span class="text-muted small">Next:</span>
                                        @if($keyword->next_crawl_at)
                                            <span class="text-muted" style="font-size: 0.75rem;">
                                                {{ $keyword->next_crawl_at->diffForHumans() }}
                                            </span>
                                        @else
                                            <span class="text-muted" style="font-size: 0.75rem;">
                                                {{ __('admin.na') }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 small text-muted">
                                {{ $keyword->created_at->format(__('common.date_format_short')) }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="d-flex align-items-center justify-content-center gap-1">
                                    @can('keyword.edit')
                                    <button class="btn btn-link p-0 text-muted" wire:click="openModal('{{ $keyword->id }}')" title="{{ __('admin.edit') }}">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </button>
                                    @endcan
                                    @can('keyword.crawl')
                                    <button class="btn btn-link p-0 {{ ($keyword->crawl_status ?? 'pending') === 'pending' ? 'text-primary' : 'text-muted' }}" 
                                            wire:click="startCrawl('{{ $keyword->id }}')" 
                                            title="Start Crawl"
                                            {{ ($keyword->crawl_status ?? 'pending') !== 'pending' ? 'disabled' : '' }}>
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9v-9m0-9v9"></path>
                                        </svg>
                                    </button>
                                    @endcan
                                    @can('keyword.edit')
                                    <button class="btn btn-link p-0 text-{{ $keyword->is_active ? 'warning' : 'success' }}" wire:click="toggleStatus('{{ $keyword->id }}')" title="{{ $keyword->is_active ? __('admin.deactivate') : __('admin.activate') }}">
                                        @if($keyword->is_active)
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        @else
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h1m4 0h1m-6-4h.01M19 10h.01M12 18h.01M5 10h.01M12 3a9 9 0 100 18 9 9 0 000-18z"></path>
                                        </svg>
                                        @endif
                                    </button>
                                    @endcan
                                    @can('keyword.delete')
                                    <button class="btn btn-link p-0 text-danger" wire:click.prevent="$dispatch('showConfirmation', {
                                                title: '{{ __('admin.delete_item', ['name' => $keyword->phrase]) }}',
                                                message: '{{ __('admin.delete_confirmation', ['name' => $keyword->phrase]) }}',
                                                confirmText: '{{ __('admin.delete') }}',
                                                confirmClass: 'btn-danger',
                                                cancelText: '{{ __('admin.cancel') }}',
                                                cancelClass: 'btn-light text-dark',
                                                iconClass: 'text-danger icon-xs',
                                                iconPath: 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                                                action: 'delete',
                                                parameters: ['{{$keyword->id}}'],
                                            })" title="{{ __('admin.delete') }}">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="text-muted">
                                    <svg class="mb-3 opacity-50" width="48" height="48" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                    <p class="mb-0 fw-medium">{{ __('admin.no_keywords_found') }}</p>
                                    <p class="small text-muted">{{ __('admin.try_adjusting_search') }}</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($keywords->hasPages())
        <div class="card-footer bg-white border-top">
            {{ $keywords->links() }}
        </div>
        @endif
    </div>

    @include('livewire.admin.keywords.partials.modal')
</div>