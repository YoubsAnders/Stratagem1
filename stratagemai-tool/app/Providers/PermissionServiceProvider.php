<?php

namespace App\Providers;

use App\Helpers\PermissionHelper;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;

class PermissionServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton('permission-helper', function () {
            return new PermissionHelper();
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Register Blade directives for easier permission checking in views
        Blade::directive('canany_permissions', function ($permissions) {
            return "<?php if(\\App\\Helpers\\PermissionHelper::hasAnyPermission($permissions)): ?>";
        });

        Blade::directive('endcanany_permissions', function () {
            return '<?php endif; ?>';
        });

        Blade::directive('canall_permissions', function ($permissions) {
            return "<?php if(\\App\\Helpers\\PermissionHelper::hasAllPermissions($permissions)): ?>";
        });

        Blade::directive('endcanall_permissions', function () {
            return '<?php endif; ?>';
        });

        Blade::directive('permission_level', function ($feature) {
            return "<?php \$permissionLevel = \\App\\Helpers\\PermissionHelper::getFeaturePermissionLevel($feature); ?>";
        });

        // REMOVED: The global helper function definition to prevent redeclaration errors.
        // If you need a global 'permission()' helper, ensure it's loaded via composer.json 'files' array.
        // if (!function_exists('permission')) {
        //     function permission() {
        //         return app('permission-helper');
        //     }
        // }
    }
}
