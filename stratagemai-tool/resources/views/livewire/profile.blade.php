<div class="container-fluid p-4 py-3">
    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h4 text-dark fw-bold mb-1">{{ __('profile.settings') }}</h1>
            <p class="text-muted small mb-0">{{ __('profile.description') }}</p>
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('profile.account_status') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ __('profile.active') }}</div>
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
                            <div class="text-muted small">{{ __('admin.email_verified') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ auth()->user()->email_verified_at ? __('admin.yes') : __('admin.no') }}</div>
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
                            <div class="text-muted small">{{ __('admin.member_since') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ auth()->user()->created_at->format('M Y') }}</div>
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m0 0a2 2 0 01-2 2m-2-2a2 2 0 00-2 2m2-2h8m-8 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7V5a2 2 0 012-2"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.last_login') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ auth()->user()->updated_at->format('M j') }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col">
            <!-- Profile Information Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom">
                    <div class="">
                        <h5 class="card-title mb-0">{{ __('admin.profile_information') }}</h5>
                        <small class="text-muted">{{ __('admin.update_account_profile_info') }}</small>
                    </div>
                </div>
                <div class="card-body p-3">
                    <form wire:submit.prevent="updateProfile">
                        <div class="row mb-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label small text-muted fw-medium">{{ __('admin.full_name') }}</label>
                                <input type="text" class="form-control" wire:model="name" placeholder="{{ __('profile.name_placeholder') }}" required>
                                @error('name') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small text-muted fw-medium">{{ __('admin.email_address') }}</label>
                                <input type="email" class="form-control" wire:model="email" placeholder="{{ __('profile.email_placeholder') }}" required>
                                @error('email') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label small text-muted fw-medium">{{ __('profile.phone') }}</label>
                                <input type="tel" class="form-control" wire:model="phone" placeholder="{{ __('profile.phone_placeholder') }}">
                                @error('phone') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small text-muted fw-medium">{{ __('profile.job_title') }}</label>
                                <input type="text" class="form-control" wire:model="job_title" placeholder="{{ __('profile.job_title_placeholder') }}">
                                @error('job_title') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="form-group mb-3">
                            <label class="form-label small text-muted fw-medium">{{ __('profile.language') }}</label>
                            <select class="form-select" wire:model="locale" wire:change="$set('localeChanged', true)">
                                <option value="en">{{ __('admin.english') }}</option>
                                <option value="fr">{{ __('admin.french') }}</option>
                            </select>
                            @error('locale') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            @if(isset($localeChanged) && $localeChanged)
                            <div class="text-info small mt-1">
                                <svg class="me-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                {{ __('admin.save_profile_to_apply_language') }}
                            </div>
                            @endif
                        </div>
                        <div class="mt-4 d-flex align-items-center justify-content-between gap-3">
                            <div>
                                @if (session('profile-updated'))
                                <div class="text-success small ">
                                    <svg class="me-1" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    {{ session('profile-updated') }}
                                </div>
                                @endif
                            </div>
                            <button type="submit" class="btn btn-primary px-4">
                                <svg class="me-2" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                                {{ __('admin.update_profile') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col">

            <!-- Change Password Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom">
                    <div class="">
                        <h5 class="card-title mb-0">{{ __('admin.change_password') }}</h5>
                        <small class="text-muted">{{ __('admin.password_security_recommendation') }}</small>
                    </div>
                </div>
                <div class="card-body p-3">
                    <form wire:submit.prevent="updatePassword">

                        <div class="form-group mb-3">
                            <label class="form-label small text-muted fw-medium">{{ __('profile.current_password') }}</label>
                            <input type="password" class="form-control" wire:model="current_password" placeholder="{{ __('profile.current_password_placeholder') }}" required>
                            @error('current_password') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div class='form-group row mb-3'>
                            <div class="col-12 col-md-6 col-lg-6">
                                <label class="form-label small text-muted fw-medium">{{ __('profile.new_password') }}</label>
                                <input type="password" class="form-control" wire:model="password" placeholder="{{ __('profile.new_password_placeholder') }}" required>
                                @error('password') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12 col-md-6 col-lg-6">
                                <label class="form-label small text-muted fw-medium">{{ __('admin.confirm_password') }}</label>
                                <input type="password" class="form-control" wire:model="password_confirmation" placeholder="{{ __('profile.confirm_password_placeholder') }}" required>
                                @error('password_confirmation') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="mt-4 d-flex justify-content-between align-items-center gap-3">
                            <div>
                                @if (session('password-updated'))
                                <div class="text-success small">
                                    <svg class="me-1" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    {{ session('password-updated') }}
                                </div>
                                @endif
                            </div>
                            <button type="submit" class="btn btn-primary px-4">
                                <svg class="me-2" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m0 0a2 2 0 01-2 2m-2-2a2 2 0 00-2 2m2-2h8m-8 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7V5a2 2 0 012-2"></path>
                                </svg>
                                {{ __('admin.update_password') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- API Token Management -->
    @can('admin')
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom">
            <div class="">
                <h5 class="card-title mb-0">{{ __('admin.api_tokens') }}</h5>
                <small class="text-muted">{{ __('admin.manage_personal_access_tokens') }}</small>
            </div>
        </div>
        <div class="card-body">
            <!-- Create New Token -->
            <div class="mb-4">
                <div class="form-group ">
                    <label class="form-label small text-muted fw-medium">{{ __('admin.token_name') }}</label>
                    <input type="text" class="form-control" wire:model="tokenName" placeholder="{{ __('profile.token_name_placeholder') }}">
                </div>
                <div class="form-group">
                    <label class="form-label small text-muted fw-medium">&nbsp;</label>
                    <button type="button" class="btn btn-primary w-100" wire:click="createToken">
                        <svg class="me-2" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        {{ __('admin.create_token') }}
                    </button>
                </div>
            </div>
            <!-- Display New Token -->
            @if(session('new-token'))
            <div class="alert alert-success" role="alert">
                <h6 class="alert-heading">{{ __('admin.token_created_successfully') }}</h6>
                <p class="mb-2">{{ __('admin.copy_token_security_message') }}</p>
                <div class="input-group">
                    <input type="text" class="form-control" id="new-token-input" value="{{ session('new-token') }}" readonly>
                    <button class="btn btn-outline-primary" type="button" onclick="copyTokenToClipboard()">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                        </svg>
                    </button>
                </div>
            </div>
            @endif

            <!-- Existing Tokens -->
            <div class="mt-4">
                <h6 class="mb-3">{{ __('admin.existing_tokens') }}</h6>
                @if($tokens->count() > 0)
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead>
                            <tr>
                                <th>{{ __('profile.token_name') }}</th>
                                <th>{{ __('profile.last_used') }}</th>
                                <th>{{ __('profile.created') }}</th>
                                <th>{{ __('profile.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tokens as $token)
                            <tr>
                                <td>{{ $token->name }}</td>
                                <td>
                                    @if($token->last_used_at)
                                    <span class="text-muted small">{{ $token->last_used_at->diffForHumans() }}</span>
                                    @else
                                    <span class="text-muted small">{{ __('admin.never') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="text-muted small">{{ $token->created_at->format('M j, Y') }}</span>
                                </td>
                                <td>
                                    <a class="text-danger " wire:click.prevent="$dispatch('showConfirmation', {
                                                title: '{{__('admin.delete_token_title', ['name' => $token->name])}}',
                                                message: '{{__('admin.delete_token_message')}}',
                                                confirmText: '{{__('admin.delete')}}',
                                                confirmClass: 'btn-danger',
                                                cancelText: '{{__('admin.cancel')}}',
                                                cancelClass: 'btn-light text-dark',
                                                iconClass: 'text-danger icon-xs',
                                                iconPath: 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                                                action: 'deleteToken',
                                                parameters: ['{{$token->id}}'],
                                            })" title="{{ __('admin.delete_token') }}">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <p class="text-muted small">{{ __('admin.no_api_tokens') }}</p>
                @endif
            </div>
        </div>
    </div>
    @endcan

    <!-- Delete Account Card -->
    <div class="card border-0 shadow-sm border-danger">
        <div class="card-header bg-danger bg-opacity-10 border-bottom border-danger border-opacity-25">
            <div class="">
                <h5 class="card-title mb-0 text-danger">{{ __('admin.delete_account') }}</h5>
                <small class="text-muted">{{ __('admin.action_cannot_be_undone') }}</small>
            </div>
        </div>
        <div class="card-body">
            <p class="text-muted small mb-3">
                {{ __('admin.delete_account_warning') }}
            </p>

            @if (!$showDeleteConfirmation)
            <button class="btn btn-danger px-4" wire:click="confirmDelete">
                <svg class="me-2" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                </svg>
                {{ __('admin.delete_account') }}
            </button>
            @else
            <div class="border bg-danger-subtle border-opacity-25 rounded p-3 bg-danger bg-opacity-5">
                <h6 class="text-danger mb-2">{{ __('admin.confirm_delete_account') }}</h6>
                <p class="text-muted small mb-3">
                    {{ __('admin.delete_account_confirmation_text') }}
                </p>
                <form wire:submit.prevent="deleteAccount">
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-medium">{{ __('admin.enter_password_confirm') }}</label>
                        <input type="password" class="form-control" wire:model="deletePassword" placeholder="{{ __('profile.delete_password_placeholder') }}" required>
                        @error('deletePassword') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="submit" class="btn btn-danger px-4">
                            <svg class="me-2" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                            {{ __('admin.delete_account') }}
                        </button>
                        <button type="button" class="btn btn-secondary px-4" wire:click="cancelDelete">
                            {{ __('admin.cancel') }}
                        </button>
                    </div>
                </form>
            </div>
            @endif
        </div>
    </div>

    @push('scripts')
    <script>
        function copyTokenToClipboard() {
            const input = document.getElementById('new-token-input');
            copyToClipboard(input.value);
        }

        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(function() {
                // Show success feedback
                const button = event.target.closest('button');
                const originalContent = button.innerHTML;
                button.innerHTML = '<svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>';
                button.classList.add('btn-success');
                button.classList.remove('btn-outline-secondary');

                setTimeout(() => {
                    button.innerHTML = originalContent;
                    button.classList.remove('btn-success');
                    button.classList.add('btn-outline-secondary');
                }, 2000);
            }).catch(function(err) {
                console.error('Failed to copy text: ', err);
            });
        }

        // Listen for locale change events
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('locale-changed', (event) => {
                // Show a brief loading message
                const successMessage = document.createElement('div');
                successMessage.innerHTML = `
                    <div class="alert alert-info alert-dismissible fade show position-fixed top-0 start-50 translate-middle-x mt-3" style="z-index: 9999;">
                        <div class="d-flex align-items-center">
                            <div class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></div>
                            <span>{{ __('admin.language_changing') }}...</span>
                        </div>
                    </div>
                `;
                document.body.appendChild(successMessage);
                
                // Refresh the page after a short delay to apply the new locale
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            });
        });
    </script>
    @endpush
</div>