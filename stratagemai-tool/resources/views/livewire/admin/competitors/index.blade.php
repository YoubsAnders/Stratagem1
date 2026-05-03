<div class="container-fluid p-4 py-3">
    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h4 text-dark fw-bold mb-1">{{ __('admin.competitors_partners') }}</h1>
            <p class="text-muted small mb-0">{{ __('admin.competitors_description') }}</p>
        </div>
        <div class="d-flex gap-2">
            @if(count($selectedCompetitors) > 1)
            <div class="d-flex align-items-center gap-2">
                @can('competitor.crawl')
                <button type="button" class="btn btn-success  d-flex align-items-center gap-1" wire:click="startBulkCrawl">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9v-9m0-9v9"></path>
                    </svg>
                    Crawl Selected ({{ count($selectedCompetitors) }})
                </button>
                @endcan
                <button type="button" class="btn btn-outline-secondary " wire:click="clearSelection">
                    Clear
                </button>
            </div>
            @endif
            @can('competitor.create')
            <button type="button" class="btn btn-primary d-flex align-items-center gap-2 px-3 py-2 fw-semibold" wire:click="openModal">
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.total_entries') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ is_array($competitors) ? count($competitors) : ($competitors->total() ?? 0) }}</div>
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
                            <div class="text-muted small">{{ __('common.active') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $competitors->where('is_active', true)->count() }}</div>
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.competitors') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $competitors->where('relationship_type', 'competitor')->count() }}</div>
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 4V2a1 1 0 011-1h8a1 1 0 011 1v2m0 0V1a1 1 0 011-1h2a1 1 0 011 1v16a1 1 0 01-1 1H4a1 1 0 01-1-1V4a1 1 0 011-1h2a1 1 0 011 1v0"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.partners') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $competitors->where('relationship_type', 'partner')->count() }}</div>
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
                <div class="col-12 col-md-6 col-lg-{{ $isSuperAdmin ? '3' : '4' }}">
                    <label class="form-label small text-muted fw-medium">{{ __('admin.search') }}</label>
                    <div class="position-relative">
                        <svg class="position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <input type="text" class="form-control ps-5" placeholder="{{ __('admin.search_names_websites_industry') }}"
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
                    <label class="form-label small text-muted fw-medium">{{ __('admin.type') }}</label>
                    <select class="form-select" wire:model.live="relationshipFilter">
                        <option value="">{{ __('admin.all_types') }}</option>
                        <option value="competitor">{{ __('admin.competitors') }}</option>
                        <option value="partner">{{ __('admin.partners') }}</option>
                    </select>
                </div>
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
                <div class="col-12 col-lg-1">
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
                <h5 class="card-title mb-0">{{ __('admin.entries_list') }}</h5>
                <small class="text-muted">{{ $competitors->total() }} {{ __('admin.total_entries_lower') }}</small>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">
                                <input type="checkbox" class="form-check-input" wire:click="toggleSelectAll"
                                    @if(count(array_intersect($selectedCompetitors, $competitors->pluck('id')->toArray())) === count($competitors) && count($competitors) > 0) checked @endif>
                            </th>
                            <th class="border-0 px-4 py-3">
                                <div class="d-flex align-items-center gap-2">
                                    <a href="#" wire:click.prevent="sortBy('name')" class="text-decoration-none text-dark fw-medium">
                                        {{ __('admin.name') }}
                                        @if($sortBy === 'name')
                                        <svg class="ms-1" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M{{ $sortDirection === 'asc' ? '7 14l5-5 5 5' : '7 10l5 5 5-5' }}"></path>
                                        </svg>
                                        @endif
                                    </a>
                                </div>
                            </th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.type') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.category') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.status') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.crawl_info') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.created') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($competitors as $competitor)
                        <tr class="border-bottom border-opacity-25">
                            <td class="px-4 py-3">
                                <input type="checkbox" class="form-check-input"
                                    wire:model.live="selectedCompetitors"
                                    value="{{ $competitor->id }}">
                            </td>
                            <td class="px-4 py-3">
                                <div>
                                    <div class="fw-medium text-dark">{{ $competitor->name }}</div>
                                    @if($competitor->industry)
                                    <small class="text-muted">{{ $competitor->industry }}</small>
                                    @endif
                                    @if($competitor->website)
                                    <a href="{{ $competitor->website }}" target="_blank" class="text-decoration-none text-primary d-flex align-items-center gap-1">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                                        </svg>
                                        {{ __('admin.visit') }}
                                    </a>
                                    @else
                                    <span class="text-muted">{{ __('admin.na') }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge bg-{{ $competitor->relationship_type === 'competitor' ? 'danger' : 'success' }} bg-opacity-10 text-{{ $competitor->relationship_type === 'competitor' ? 'danger' : 'success' }} border border-{{ $competitor->relationship_type === 'competitor' ? 'danger' : 'success' }} border-opacity-25">
                                    {{ ucfirst($competitor->relationship_type) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge bg-info bg-opacity-10 text-dark border border-info border-opacity-25">{{ $competitor->category->name ?? __('admin.na') }}</span>
                            </td>

                            <td class="px-4 py-3">
                                <span class="badge bg-{{ $competitor->is_active ? 'success' : 'danger' }} bg-opacity-10 text-{{ $competitor->is_active ? 'success' : 'danger' }} border border-{{ $competitor->is_active ? 'success' : 'danger' }} border-opacity-25">
                                    {{ $competitor->is_active ? __('admin.active') : __('admin.inactive') }}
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
                                $statusColor = $statusColors[$competitor->crawl_status ?? 'pending'] ?? 'secondary';
                                @endphp
                                <div class="d-flex flex-column gap-1">
                                    <div class="d-flex align-items-center gap-1">
                                        <span class="text-muted small">Status:</span>
                                        <span class="badge bg-{{ $statusColor }} bg-opacity-10 text-{{ $statusColor }} border border-{{ $statusColor }} border-opacity-25">
                                            {{ ucfirst($competitor->crawl_status ?? 'pending') }}
                                        </span>
                                    </div>
                                    <div class="d-flex align-items-end gap-1">
                                        <span class="text-muted small">Next:</span>
                                        @if($competitor->next_crawl_at)
                                        <span class="text-muted" style="font-size: 0.75rem;">
                                            {{ $competitor->next_crawl_at->diffForHumans() }}
                                        </span>
                                        @else
                                        <span class="text-muted small" style="font-size: 0.75rem;">
                                            {{ __('admin.na') }}
                                        </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 small text-muted">
                                {{ $competitor->created_at->format(__('common.date_format_short')) }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="d-flex align-items-center justify-content-center gap-1">
                                    @can('competitor.edit')
                                    <button type="button" class="btn btn-link p-0 text-muted" wire:click="openModal('{{ $competitor->id }}')" title="{{ __('admin.edit') }}">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </button>
                                    @endcan
                                    @can('competitor.crawl')
                                    <button type="button" class="btn btn-link p-0 {{ ($competitor->crawl_status ?? 'pending') === 'pending' ? 'text-primary' : 'text-muted' }}"
                                        wire:click="startCrawl('{{ $competitor->id }}')"
                                        title="Start Crawl"
                                        {{ ($competitor->crawl_status ?? 'pending') !== 'pending' ? 'disabled' : '' }}>
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9v-9m0-9v9"></path>
                                        </svg>
                                    </button>
                                    @endcan
                                    @can('competitor.edit')
                                    <button class="btn btn-link p-0 text-{{ $competitor->is_active ? 'warning' : 'success' }}"
                                        wire:click="toggleStatus('{{ $competitor->id }}')"
                                        title="{{ $competitor->is_active ? __('admin.deactivate') : __('admin.activate') }}">
                                        @if($competitor->is_active)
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
                                    @can('competitor.delete')
                                    <button type="button" class="btn btn-link p-0 text-danger" wire:click.prevent="$dispatch('showConfirmation', {
                                                title: '{{ __('admin.delete_item', ['name' => $competitor->name]) }}',
                                                message: '{{ __('admin.delete_confirmation', ['name' => $competitor->name]) }}',
                                                confirmText: '{{ __('admin.delete') }}',
                                                confirmClass: 'btn-danger',
                                                cancelText: '{{ __('admin.cancel') }}',
                                                cancelClass: 'btn-light text-dark',
                                                iconClass: 'text-danger icon-xs',
                                                iconPath: 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                                                action: 'delete',
                                                parameters: ['{{$competitor->id}}'],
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
                            <td colspan="8" class="text-center py-5">
                                <div class="text-muted">
                                    <svg class="mb-3 opacity-50" width="48" height="48" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                    <p class="mb-0 fw-medium">{{ __('admin.no_competitors_partners_found') }}</p>
                                    <p class="small text-muted">{{ __('admin.try_adjusting_criteria') }}</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($competitors->hasPages())
        <div class="card-footer bg-white border-top">
            {{ $competitors->links() }}
        </div>
        @endif
    </div>

    @include('livewire.admin.competitors.partials.modal')
</div>