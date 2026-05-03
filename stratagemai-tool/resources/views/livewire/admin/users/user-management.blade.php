@props(['users', 'services', 'roles', 'alertChannelOptions', 'availableAlertConditions'])

<div class="container-fluid p-4 py-2">
    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h4 text-dark fw-bold mb-1">{{ __('admin.user_management') }}</h1>
            <p class="text-muted small mb-0">{{ __('admin.user_management_description') }}</p>
        </div>
        @can('user.create')
        <button class="btn btn-primary d-flex align-items-center gap-2 px-3 py-2 fw-semibold" wire:click="openCreateModal">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
            </svg>
            {{ __('admin.add_new_user') }}
        </button>
        @endcan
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.total_users') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $users->total() ?? 0 }}</div>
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
                            <div class="text-muted small">{{ __('admin.active_users') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $users->where('is_active', true)->count() }}</div>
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('app.services') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $services->count() }}</div>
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
                            <div class="text-muted small">{{ __('admin.inactive_users') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $users->where('is_active', false)->count() }}</div>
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
                <div class="col-12 col-md-6 col-lg-4">
                    <label class="form-label small text-muted fw-medium">{{ __('app.search') }}</label>
                    <div class="position-relative">
                        <svg class="position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <input type="text" class="form-control ps-5" placeholder="{{ __('admin.search_users') }}"
                            wire:model.live.debounce.500ms="search">
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label small text-muted fw-medium">{{ __('app.service') }}</label>
                    <select class="form-select" wire:model.live="serviceFilter">
                        <option value="">{{ __('admin.all_services') }}</option>
                        @foreach($services as $service)
                        <option value="{{ $service->id }}">{{ $service->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label small text-muted fw-medium">{{ __('admin.role') }}</label>
                    <select class="form-select" wire:model.live="roleFilter">
                        <option value="">{{ __('admin.all_roles') }}</option>
                        @foreach($roles as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-6 col-lg-2">
                    <label class="form-label small text-muted fw-medium">{{ __('app.status') }}</label>
                    <select class="form-select" wire:model.live="statusFilter">
                        <option value="">{{ __('admin.all_statuses') }}</option>
                        <option value="1">{{ __('app.active') }}</option>
                        <option value="0">{{ __('app.inactive') }}</option>
                    </select>
                </div>
                <div class="col-12 col-md-6 col-lg-2">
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
                <h5 class="card-title mb-0">{{ __('admin.users_list') }}</h5>
                <small class="text-muted">{{ $users->total() }} {{ __('admin.total_users_lowercase') }}</small>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="border-0 px-4 py-2 text-muted fw-medium">{{ __('admin.user') }}</th>
                            <th class="border-0 px-4 py-2 text-muted fw-medium">{{ __('admin.service_roles') }}</th>
                            <th class="border-0 px-4 py-2 text-muted fw-medium">{{ __('admin.alert_subs') }}</th>
                            <th class="border-0 px-4 py-2 text-muted fw-medium">{{ __('app.status') }}</th>
                            <th class="border-0 px-4 py-2 text-muted fw-medium">{{ __('admin.last_login') }}</th>
                            <th class="border-0 px-4 py-2 text-muted fw-medium">{{ __('app.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                        <tr class="border-bottom border-opacity-25">
                            <td class="px-4 py-2">
                                <div class="d-flex align-items-center">
                                    <div class="avatar bg-dark text-white me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; border-radius: 10%;">
                                        {{ strtoupper(substr($user->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <strong class="text-dark">{{ $user->name }}</strong>
                                        <br>
                                        <small class="text-muted">{{ $user->email }}</small>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-2">
                                <span class="text-muted small"> {{ __('admin.services_label') }} : </span>
                                @if($user->service)
                                <span class="badge bg-info bg-opacity-10 text-dark border border-info border-opacity-25">{{ $user->service->name }}</span>
                                @else
                                <span class="text-muted">{{ __('admin.no_service') }}</span>
                                @endif

                                <div class="py-2">
                                    <span class="text-muted small"> {{ __('admin.roles_label') }} : </span>
                                    @foreach($user->roles as $role)
                                    <span class="badge bg-info bg-opacity-10 text-dark border border-info border-opacity-25 me-1 mb-1">{{ $role->name }}</span>
                                    @endforeach
                                    @if($user->roles->isEmpty())
                                    <span class="text-muted">{{ __('admin.no_roles') }}</span>
                                    @endif
                                </div>
                            </td>
                            {{-- Alert Subscription Column --}}
                            <td class="px-4 py-2">
                                @if($user->is_subscribed_to_alerts)
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">{{ __('app.yes') }}</span>
                                @else
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">{{ __('app.no') }}</span>
                                @endif
                            </td>

                            <td class="px-4 py-2">
                                @if($user->is_active)
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">{{ __('app.active') }}</span>
                                @else
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">{{ __('app.inactive') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-2">
                                @if($user->last_login_at)
                                {{ $user->last_login_at->format(__('common.datetime_format')) }}
                                @else
                                <span class="text-muted">{{ __('app.never') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-2">
                                <div class="d-flex align-items-center justify-content-center gap-1">
                                    @can('user.edit')
                                    <button class="btn btn-link p-0 text-muted" wire:click="openEditModal('{{ $user->id }}')" title="{{ __('admin.edit_user') }}">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </button>
                                    @endcan
                                    @canany(['user.password.change', 'user.edit'])
                                    <button class="btn btn-link p-0 text-info" wire:click="openPasswordModal('{{ $user->id }}')" title="{{ __('admin.change_password') }}">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v-2l-4.257-4.257A6 6 0 0117 9zm-6 6l3 3m-3-3l-3-3m3 3h12"></path>
                                        </svg>
                                    </button>
                                    @endcanany
                                    @can('user.edit')
                                    <button class="btn btn-link p-0 text-{{ $user->is_active ? 'warning' : 'success' }}" wire:click="toggleUserStatus('{{ $user->id }}')" title="{{ $user->is_active ? __('admin.deactivate') : __('admin.activate') }}">
                                        @if($user->is_active)
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        @else
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        @endif
                                    </button>
                                    @endcan
                                    @can('user.delete')
                                    <button class="btn btn-link p-0 text-danger" wire:click.prevent="$dispatch('showConfirmation', {
                                                title: '{{__('Delete :name?', ['name' => $user->name])}}',
                                                message: '{{__('Are you sure you want to delete :name ? This action cannot be undone.',['name' => $user->name])}}',
                                                confirmText: '{{__('Delete')}}',
                                                confirmClass: 'btn-danger',
                                                cancelText: '{{__('Cancel')}}',
                                                cancelClass: 'btn-light text-dark',
                                                iconClass: 'text-danger icon-xs',
                                                iconPath: 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                                                action: 'delete',
                                                parameters: ['{{$user->id}}'],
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
                            <td colspan="8" class="text-center py-5"> {{-- Updated colspan to 8 --}}
                                <div class="text-muted">
                                    <svg class="mb-3 opacity-50" width="48" height="48" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z" />
                                    </svg>
                                    <p class="mb-0 fw-medium">{{ __('admin.no_users_found') }}</p>
                                    <p class="small text-muted">{{ __('admin.try_adjusting_search_or_create_user') }}</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($users->hasPages())
        <div class="card-footer bg-white border-top">
            {{ $users->links() }}
        </div>
        @endif
    </div>

    @include('livewire.admin.users.partials.user-create-modal')
    @include('livewire.admin.users.partials.user-password-modal')

</div>