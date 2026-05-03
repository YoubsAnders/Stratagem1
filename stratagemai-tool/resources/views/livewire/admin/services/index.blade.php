<div class="container-fluid p-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h4 text-dark fw-bold mb-1">{{ __('app.services') }}</h1>
            <p class="text-muted small mb-0">{{ __('admin.services_description') }}</p>
        </div>
        @can('service.create')
        <button class="btn btn-primary d-flex align-items-center gap-2 px-3 py-2 fw-semibold" wire:click="openModal">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
            </svg>
            {{ __('admin.add_new') }}
        </button>
        @endcan
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-primary bg-opacity-10 p-2 rounded">
                                <svg class="text-primary" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.total_services') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $stats['total_services'] }}</div>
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
                            <div class="text-muted small">{{ __('admin.active_services') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $stats['active_services'] }}</div>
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.with_managers') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $stats['services_with_managers'] }}</div>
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
                            <div class="text-muted small">{{ __('admin.inactive_services') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $stats['inactive_services'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label small text-muted fw-medium">{{ __('app.search') }}</label>
                    <div class="position-relative">
                        <svg class="position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <input type="text" class="form-control ps-5" placeholder="{{ __('admin.search_services') }}" wire:model.live.debounce.500ms="search">
                    </div>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label small text-muted fw-medium">{{ __('app.status') }}</label>
                    <select class="form-select" wire:model.live="statusFilter">
                        <option value="">{{ __('admin.all_statuses') }}</option>
                        <option value="1">{{ __('app.active') }}</option>
                        <option value="0">{{ __('app.inactive') }}</option>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label small text-muted fw-medium">{{ __('admin.manager') }}</label>
                    <select class="form-select" wire:model.live="managerFilter">
                        <option value="">{{ __('admin.all_managers') }}</option>
                        @foreach ($managers as $manager)
                        <option value="{{ $manager->id }}">{{ $manager->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label small text-muted fw-medium">{{ __('admin.per_page') }}</label>
                    <select class="form-select" wire:model.live="perPage">
                        <option value="5">5</option>
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="20">20</option>
                        <option value="30">30</option>
                        <option value="50">50</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom">
            <div class="d-flex justify-content-between align-items-center py-2">
                <h5 class="card-title mb-0">{{ __('admin.services_list') }}</h5>
                <small class="text-muted">{{ $services->total() }} {{ __('admin.total_services_lowercase') }}</small>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="border-0 px-4 py-3">
                                <div class="d-flex align-items-center gap-2">
                                    <a href="#" wire:click.prevent="sortBy('name')" class="text-decoration-none text-dark fw-medium">
                                        {{ __('admin.service_name') }}
                                        @if($sortBy === 'name')
                                        <svg class="ms-1" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M{{ $sortDirection === 'asc' ? '7 14l5-5 5 5' : '7 10l5 5 5-5' }}"></path>
                                        </svg>
                                        @endif
                                    </a>
                                </div>
                            </th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.code') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.manager') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('admin.service_users') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('app.status') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('app.created') }}</th>
                            <th class="border-0 px-4 py-3 text-muted fw-medium">{{ __('app.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($services as $service)
                        <tr class="border-bottom border-opacity-25">
                            <td class="px-4 py-3">
                                <div class="fw-medium text-dark">{{ $service->name }}</div>
                                @if($service->description)
                                <div class="text-muted small">{{ Str::limit($service->description, 50) }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge bg-secondary bg-opacity-10 text-dark border border-secondary border-opacity-25">
                                    {{ $service->code }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                @if($service->manager)
                                <div class="fw-medium">{{ $service->manager->name }}</div>
                                <div class="text-muted small">{{ $service->manager->email }}</div>
                                @else
                                <span class="text-muted">{{ __('admin.no_manager_assigned') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge bg-info bg-opacity-10 text-dark border border-info border-opacity-25">
                                    {{ $service->users_count }} {{ __('admin.user_count', ['count' => $service->users_count]) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge bg-{{ $service->is_active ? 'success' : 'danger' }} bg-opacity-10 text-{{ $service->is_active ? 'success' : 'danger' }} border border-{{ $service->is_active ? 'success' : 'danger' }} border-opacity-25">
                                    {{ $service->is_active ? __('app.active') : __('app.inactive') }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-muted small">{{ $service->created_at->format(__('common.date_format_short')) }}</div>
                                <div class="text-muted small">{{ $service->created_at->format('g:i A') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="d-flex align-items-center justify-content-center gap-1">
                                    @can('service.edit')
                                    <button class="btn btn-link p-0 text-muted" wire:click.prevent="openModal('{{ $service->id }}')" title="{{ __('app.edit') }}">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </button>
                                    <button class="btn btn-link p-0 text-{{ $service->is_active ? 'warning' : 'success' }}" wire:click.prevent="toggleStatus('{{ $service->id }}')" title="{{ $service->is_active ? __('admin.deactivate') : __('admin.activate') }}">
                                        @if($service->is_active)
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
                                    @can('service.delete')
                                    {{-- Use showConfirmation to dispatch the event that the confirmation modal listens to --}}
                                    <button class="btn btn-link p-0 text-danger" wire:click.prevent="$dispatch('showConfirmation', {
                                                title: '{{__('Delete :name', ['name' => $service->name])}}',
                                                message: '{{__('Are you sure you want to delete :name ? This action cannot be undone.',['name' => $service->name])}}',
                                                confirmText: '{{__('Delete')}}',
                                                confirmClass: 'btn-danger',
                                                cancelText: '{{__('Cancel')}}',
                                                cancelClass: 'btn-light text-dark',
                                                iconClass: 'text-danger icon-xs',
                                                iconPath: 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                                                action: 'deleteConfirmed', // This action should match the #[On] in the component
                                                parameters: ['{{$service->id}}'],
                                            })" title="{{ __('app.delete') }}">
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
                            <td colspan="7" class="text-center py-4 text-muted">
                                <div class="mb-2">
                                    <svg width="48" height="48" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="mx-auto text-muted">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                </div>
                                <div>{{ __('admin.no_services_found') }}</div>
                                <div class="small">{{ __('admin.create_first_service') }}</div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($services->hasPages())
        <div class="card-footer bg-white border-top">
            {{ $services->links() }}
        </div>
        @endif
    </div>

    @include('livewire.admin.services.partials.modal')
</div>
