<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use App\Models\Setting;

class Settings extends Component
{
    use AuthorizesRequests;

    public $activeTab = 'general';

    // Settings arrays
    public $general_settings = [];
    public $notification_settings = [];
    public $security_settings = [];
    public $api_settings = [];

    protected $rules = [
        'general_settings.app_name' => 'required|string|max:255',
        'general_settings.app_description' => 'required|string|max:500',
        'general_settings.timezone' => 'required|string',
        'general_settings.date_format' => 'required|string',
        'general_settings.items_per_page' => 'required|integer|min:10|max:100',
        'general_settings.default_language' => 'required|string',
        'security_settings.session_timeout' => 'required|integer|min:15|max:480',
        'security_settings.password_expiry' => 'required|integer|min:30|max:365',
        'security_settings.max_login_attempts' => 'required|integer|min:3|max:10',
        'api_settings.rate_limit' => 'required|integer|min:100|max:10000',
        'api_settings.api_key_expiry' => 'required|integer|min:30|max:365',
        'api_settings.webhook_url' => 'nullable|url',
    ];

    public function mount()
    {
        $this->authorize('settings.view');
        $this->loadSettings();
    }

    public function loadSettings()
    {
        // Load general settings
        $this->general_settings = [
            'app_name' => Setting::getValue('app_name', 'StratagemAI'),
            'app_description' => Setting::getValue('app_description', 'Advanced competitive intelligence platform'),
            'timezone' => Setting::getValue('timezone', 'UTC'),
            'date_format' => Setting::getValue('date_format', 'Y-m-d'),
            'items_per_page' => Setting::getValue('items_per_page', 25),
            'default_language' => Setting::getValue('default_language', 'en'),
        ];

        // Load notification settings
        $this->notification_settings = [
            'email_notifications' => Setting::getValue('email_notifications', true),
            'sms_notifications' => Setting::getValue('sms_notifications', false),
            'push_notifications' => Setting::getValue('push_notifications', true),
            'daily_digest' => Setting::getValue('daily_digest', true),
            'weekly_report' => Setting::getValue('weekly_report', true),
            'alert_notifications' => Setting::getValue('alert_notifications', true),
        ];

        // Load security settings
        $this->security_settings = [
            'two_factor_enabled' => Setting::getValue('two_factor_enabled', false),
            'session_timeout' => Setting::getValue('session_timeout', 120),
            'password_expiry' => Setting::getValue('password_expiry', 90),
            'max_login_attempts' => Setting::getValue('max_login_attempts', 5),
            'require_password_change' => Setting::getValue('require_password_change', false),
        ];

        // Load API settings
        $this->api_settings = [
            'rate_limit' => Setting::getValue('rate_limit', 1000),
            'api_key_expiry' => Setting::getValue('api_key_expiry', 365),
            'webhook_enabled' => Setting::getValue('webhook_enabled', false),
            'webhook_url' => Setting::getValue('webhook_url', ''),
            'api_version' => Setting::getValue('api_version', 'v1'),
        ];
    }

    public function setActiveTab($tab)
    {
        $this->activeTab = $tab;
    }

    public function saveGeneralSettings()
    {
        $this->authorize('settings.edit');
        $this->validate([
            'general_settings.app_name' => 'required|string|max:255',
            'general_settings.app_description' => 'required|string|max:500',
            'general_settings.timezone' => 'required|string',
            'general_settings.date_format' => 'required|string',
            'general_settings.items_per_page' => 'required|integer|min:10|max:100',
            'general_settings.default_language' => 'required|string',
        ]);

        foreach ($this->general_settings as $key => $value) {
            Setting::setValue($key, $value, 'general');
        }

        $this->dispatch('showToast', message: __('admin.general_settings_saved'), type: 'success');
    }

    public function saveNotificationSettings()
    {
        $this->authorize('settings.edit');

        foreach ($this->notification_settings as $key => $value) {
            Setting::setValue($key, $value, 'notifications');
        }

        $this->dispatch('showToast', message: __('admin.notification_settings_saved'), type: 'success');
    }

    public function saveSecuritySettings()
    {
        $this->authorize('settings.edit');
        $this->validate([
            'security_settings.session_timeout' => 'required|integer|min:15|max:480',
            'security_settings.password_expiry' => 'required|integer|min:30|max:365',
            'security_settings.max_login_attempts' => 'required|integer|min:3|max:10',
        ]);

        foreach ($this->security_settings as $key => $value) {
            Setting::setValue($key, $value, 'security');
        }

        $this->dispatch('showToast', message: __('admin.security_settings_saved'), type: 'success');
    }

    public function saveApiSettings()
    {
        $this->authorize('settings.edit');
        $this->validate([
            'api_settings.rate_limit' => 'required|integer|min:100|max:10000',
            'api_settings.api_key_expiry' => 'required|integer|min:30|max:365',
            'api_settings.webhook_url' => 'nullable|url',
        ]);

        foreach ($this->api_settings as $key => $value) {
            Setting::setValue($key, $value, 'api');
        }

        $this->dispatch('showToast', message: __('admin.api_settings_saved'), type: 'success');
    }

    public function generateApiKey()
    {
        $this->authorize('settings.edit');
        $apiKey = bin2hex(random_bytes(32));

        // Save the API key
        Setting::setValue('api_key', $apiKey, 'api');

        $this->dispatch('showToast', message: __('admin.new_api_key_generated'), type: 'success');
        session()->flash('api_key', $apiKey);
    }

    public function testWebhook()
    {
        $this->authorize('settings.edit');
        if (empty($this->api_settings['webhook_url'])) {
            $this->dispatch('showToast', message: __('admin.enter_webhook_url_first'), type: 'error');
            return;
        }

        // Here you would implement actual webhook testing logic
        try {
            // Example using Laravel HTTP client
            $response = Http::post($this->api_settings['webhook_url'], [
                'test' => true,
                'message' => 'This is a test webhook from StratagemAI',
                'timestamp' => now()->toDateTimeString(),
            ]);

            if ($response->successful()) {
                $this->dispatch('showToast', message: __('admin.webhook_test_successful'), type: 'success');
            } else {
                $this->dispatch('showToast', message: __('admin.webhook_test_failed_status', ['status' => $response->status()]), type: 'error');
            }
        } catch (\Exception $e) {
            $this->dispatch('showToast', message: __('admin.webhook_test_failed_error', ['error' => $e->getMessage()]), type: 'error');
        }
    }

    public function clearCache()
    {
        $this->authorize('settings.edit');
        \Artisan::call('cache:clear');
        \Artisan::call('view:clear');
        \Artisan::call('config:clear');

        $this->dispatch('showToast', message: __('admin.cache_cleared_success'), type: 'success');
    }

    public function exportSettings()
    {
        $this->authorize('settings.view');

        $settings = Setting::all()->mapWithKeys(function ($item) {
            return [$item->key => $item->value];
        })->toArray();

        $json = json_encode($settings, JSON_PRETTY_PRINT);

        return response()->streamDownload(function () use ($json) {
            echo $json;
        }, 'settings_export_' . now()->format('Y-m-d') . '.json');
    }

    public function resetToDefaults()
    {
        $this->authorize('settings.edit');

        // Delete all settings
        Setting::truncate();

        // Reload defaults
        $this->loadSettings();

        $this->dispatch('showToast', message: __('admin.settings_reset_success'), type: 'success');
    }

    public function getStatsProperty()
    {
        return [
            'total_settings' => Setting::count(),
            'general_configured' => Setting::where('group', 'general')->count(),
            'security_features' => Setting::where('group', 'security')->count(),
            'api_endpoints' => Setting::where('group', 'api')->count(),
        ];
    }

    #[Layout('components.layouts.app')]
    #[Title('System Settings')]
    public function render()
    {
        $breadcrumbs = [
            __('app.breadcrumb.home') => route('dashboard'),
            __('app.breadcrumb.settings') => null,
        ];

        return view('livewire.admin.settings', [
            'stats' => $this->stats,
            'breadcrumbs' => $breadcrumbs,
        ]);
    }
}
