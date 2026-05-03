<div class="container-fluid p-4 py-3">
    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h4 text-dark fw-bold mb-1">{{ __('admin.system_settings') }}</h1>
            <p class="text-muted small mb-0">{{ __('admin.manage_application_configuration') }}</p>
        </div>
        <div class="d-flex gap-2">
            @can('settings.view')
            <button class="btn btn-outline-secondary d-flex align-items-center gap-2 px-3 py-2 fw-semibold" wire:click="exportSettings">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                {{ __('admin.export_settings') }}
            </button>
            @endcan
            @can('settings.edit')
            <button class="btn btn-outline-warning d-flex align-items-center gap-2 px-3 py-2 fw-semibold" wire:click="resetToDefaults" onclick="return confirm('{{ __("admin.reset_settings_confirmation") }}')">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                {{ __('admin.reset_to_defaults') }}
            </button>
            @endcan
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-primary bg-opacity-10 p-2 rounded">
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-primary">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">{{ __('admin.setting_categories') }}</div>
                            <div class="h4 mb-0 fw-bold">{{ $stats['total_settings'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-success bg-opacity-10 p-2 rounded">
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-success">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">General Settings</div>
                            <div class="h4 mb-0 fw-bold">{{ $stats['general_configured'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-warning bg-opacity-10 p-2 rounded">
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-warning">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">Security Features</div>
                            <div class="h4 mb-0 fw-bold">{{ $stats['security_features'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <div class="bg-info bg-opacity-10 p-2 rounded">
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-info">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted small">API Endpoints</div>
                            <div class="h4 mb-0 fw-bold">{{ $stats['api_endpoints'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Settings Tabs -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0">
            <ul class="nav nav-tabs card-header-tabs border-0">
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab === 'general' ? 'active' : '' }}" href="#" wire:click="setActiveTab('general')">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="me-2">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        General
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab === 'notifications' ? 'active' : '' }}" href="#" wire:click="setActiveTab('notifications')">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="me-2">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM4 17h5l-5 5v-5zM8 7v10a2 2 0 002 2h4a2 2 0 002-2V7a2 2 0 00-2-2H10a2 2 0 00-2 2z" />
                        </svg>
                        Notifications
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab === 'security' ? 'active' : '' }}" href="#" wire:click="setActiveTab('security')">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="me-2">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        Security
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab === 'api' ? 'active' : '' }}" href="#" wire:click="setActiveTab('api')">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="me-2">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        API
                    </a>
                </li>
            </ul>
        </div>

        <div class="card-body">
            <!-- General Settings Tab -->
            @if($activeTab === 'general')
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-4">
                        <label class="form-label small text-muted fw-medium">Application Name</label>
                        <input type="text" class="form-control" wire:model="general_settings.app_name" placeholder="Enter application name">
                        @error('general_settings.app_name') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label small text-muted fw-medium">Application Description</label>
                        <textarea class="form-control" wire:model="general_settings.app_description" rows="3" placeholder="Enter application description"></textarea>
                        @error('general_settings.app_description') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-4">
                                <label class="form-label small text-muted fw-medium">Timezone</label>
                                <select class="form-select" wire:model="general_settings.timezone">
                                    <option value="UTC">UTC</option>
                                    <option value="America/New_York">America/New_York</option>
                                    <option value="America/Chicago">America/Chicago</option>
                                    <option value="America/Denver">America/Denver</option>
                                    <option value="America/Los_Angeles">America/Los_Angeles</option>
                                    <option value="Europe/London">Europe/London</option>
                                    <option value="Europe/Berlin">Europe/Berlin</option>
                                    <option value="Asia/Tokyo">Asia/Tokyo</option>
                                </select>
                                @error('general_settings.timezone') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-4">
                                <label class="form-label small text-muted fw-medium">Date Format</label>
                                <select class="form-select" wire:model="general_settings.date_format">
                                    <option value="Y-m-d">YYYY-MM-DD</option>
                                    <option value="m/d/Y">MM/DD/YYYY</option>
                                    <option value="d/m/Y">DD/MM/YYYY</option>
                                    <option value="M d, Y">MMM DD, YYYY</option>
                                </select>
                                @error('general_settings.date_format') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-4">
                                <label class="form-label small text-muted fw-medium">Items Per Page</label>
                                <input type="number" class="form-control" wire:model="general_settings.items_per_page" min="10" max="100">
                                @error('general_settings.items_per_page') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-4">
                                <label class="form-label small text-muted fw-medium">Default Language</label>
                                <select class="form-select" wire:model="general_settings.default_language">
                                    <option value="en">English</option>
                                    <option value="es">Spanish</option>
                                    <option value="fr">French</option>
                                    <option value="de">German</option>
                                    <option value="it">Italian</option>
                                    <option value="pt">Portuguese</option>
                                </select>
                                @error('general_settings.default_language') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                    @can('settings.edit')
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary d-flex align-items-center gap-2 px-3 py-2 fw-semibold" wire:click="saveGeneralSettings">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Save General Settings
                        </button>
                        <button class="btn btn-outline-secondary d-flex align-items-center gap-2 px-3 py-2 fw-semibold" wire:click="clearCache">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            Clear Cache
                        </button>
                    </div>
                    @endcan
                </div>
            </div>
            @endif

            <!-- Notifications Tab -->
            @if($activeTab === 'notifications')
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-4">
                        <h6 class="mb-3 fw-semibold">Notification Preferences</h6>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" wire:model="notification_settings.email_notifications" id="emailNotifications">
                            <label class="form-check-label" for="emailNotifications">
                                Email Notifications
                            </label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" wire:model="notification_settings.sms_notifications" id="smsNotifications">
                            <label class="form-check-label" for="smsNotifications">
                                SMS Notifications
                            </label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" wire:model="notification_settings.push_notifications" id="pushNotifications">
                            <label class="form-check-label" for="pushNotifications">
                                Push Notifications
                            </label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" wire:model="notification_settings.daily_digest" id="dailyDigest">
                            <label class="form-check-label" for="dailyDigest">
                                Daily Digest
                            </label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" wire:model="notification_settings.weekly_report" id="weeklyReport">
                            <label class="form-check-label" for="weeklyReport">
                                Weekly Report
                            </label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" wire:model="notification_settings.alert_notifications" id="alertNotifications">
                            <label class="form-check-label" for="alertNotifications">
                                Alert Notifications
                            </label>
                        </div>
                    </div>
                    @can('settings.edit')
                    <button class="btn btn-primary d-flex align-items-center gap-2 px-3 py-2 fw-semibold" wire:click="saveNotificationSettings">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        Save Notification Settings
                    </button>
                    @endcan
                </div>
            </div>
            @endif

            <!-- Security Tab -->
            @if($activeTab === 'security')
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-4">
                        <h6 class="mb-3 fw-semibold">Security Settings</h6>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" wire:model="security_settings.two_factor_enabled" id="twoFactorEnabled">
                            <label class="form-check-label" for="twoFactorEnabled">
                                Two-Factor Authentication
                            </label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" wire:model="security_settings.require_password_change" id="requirePasswordChange">
                            <label class="form-check-label" for="requirePasswordChange">
                                Require Password Change on First Login
                            </label>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-4">
                                <label class="form-label small text-muted fw-medium">Session Timeout (minutes)</label>
                                <input type="number" class="form-control" wire:model="security_settings.session_timeout" min="15" max="480">
                                @error('security_settings.session_timeout') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-4">
                                <label class="form-label small text-muted fw-medium">Password Expiry (days)</label>
                                <input type="number" class="form-control" wire:model="security_settings.password_expiry" min="30" max="365">
                                @error('security_settings.password_expiry') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small text-muted fw-medium">Maximum Login Attempts</label>
                        <input type="number" class="form-control" wire:model="security_settings.max_login_attempts" min="3" max="10">
                        @error('security_settings.max_login_attempts') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                    @can('settings.edit')
                    <button class="btn btn-primary d-flex align-items-center gap-2 px-3 py-2 fw-semibold" wire:click="saveSecuritySettings">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        Save Security Settings
                    </button>
                    @endcan
                </div>
            </div>
            @endif

            <!-- API Tab -->
            @if($activeTab === 'api')
            <div class="row">
                <div class="col-md-8">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-4">
                                <label class="form-label small text-muted fw-medium">Rate Limit (requests per hour)</label>
                                <input type="number" class="form-control" wire:model="api_settings.rate_limit" min="100" max="10000">
                                @error('api_settings.rate_limit') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-4">
                                <label class="form-label small text-muted fw-medium">API Key Expiry (days)</label>
                                <input type="number" class="form-control" wire:model="api_settings.api_key_expiry" min="30" max="365">
                                @error('api_settings.api_key_expiry') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small text-muted fw-medium">API Version</label>
                        <select class="form-select" wire:model="api_settings.api_version">
                            <option value="v1">v1</option>
                            <option value="v2">v2</option>
                        </select>
                    </div>
                    <div class="mb-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" wire:model="api_settings.webhook_enabled" id="webhookEnabled">
                            <label class="form-check-label" for="webhookEnabled">
                                Enable Webhooks
                            </label>
                        </div>
                    </div>
                    @if($api_settings['webhook_enabled'])
                    <div class="mb-4">
                        <label class="form-label small text-muted fw-medium">Webhook URL</label>
                        <div class="input-group">
                            <input type="url" class="form-control" wire:model="api_settings.webhook_url" placeholder="https://your-webhook-url.com">
                            @can('settings.edit')
                            <button class="btn btn-outline-secondary" wire:click="testWebhook">Test</button>
                            @endcan
                        </div>
                        @error('api_settings.webhook_url') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                    @endif

                    @can('settings.edit')
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary d-flex align-items-center gap-2 px-3 py-2 fw-semibold" wire:click="saveApiSettings">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Save API Settings
                        </button>
                        <button class="btn btn-outline-secondary d-flex align-items-center gap-2 px-3 py-2 fw-semibold" wire:click="generateApiKey">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                            </svg>
                            Generate New API Key
                        </button>
                    </div>
                    @endcan

                    @if(session('api_key'))
                    <div class="alert alert-info mt-3">
                        <div class="d-flex align-items-center">
                            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="me-2">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div>
                                <strong>New API Key Generated</strong>
                                <div class="mt-1">
                                    <code class="bg-light p-2 rounded">{{ session('api_key') }}</code>
                                </div>
                                <small class="text-muted d-block mt-1">Please save this API key securely. It will not be shown again.</small>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>
</div>