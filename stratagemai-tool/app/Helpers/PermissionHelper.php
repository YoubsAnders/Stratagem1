<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Auth;

class PermissionHelper
{
    /**
     * Check if user has any of the given permissions
     */
    public static function hasAnyPermission(array $permissions): bool
    {
        if (!Auth::check()) {
            return false;
        }

        $user = Auth::user();
        
        foreach ($permissions as $permission) {
            if ($user->hasPermissionTo($permission)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check if user has all of the given permissions
     */
    public static function hasAllPermissions(array $permissions): bool
    {
        if (!Auth::check()) {
            return false;
        }

        $user = Auth::user();
        
        foreach ($permissions as $permission) {
            if (!$user->hasPermissionTo($permission)) {
                return false;
            }
        }
        
        return true;
    }

    /**
     * Get user's permission level for a feature (view, create, edit, delete, manage)
     */
    public static function getFeaturePermissionLevel(string $feature): array
    {
        if (!Auth::check()) {
            return [];
        }

        $user = Auth::user();
        $permissions = [];

        $levels = ['view', 'create', 'edit', 'delete', 'manage'];
        
        foreach ($levels as $level) {
            $permission = "{$feature}.{$level}";
            if ($user->hasPermissionTo($permission)) {
                $permissions[] = $level;
            }
        }

        return $permissions;
    }

    /**
     * Check if user can perform CRUD operations on a feature
     */
    public static function canManageFeature(string $feature): bool
    {
        return self::hasAllPermissions([
            "{$feature}.view",
            "{$feature}.create", 
            "{$feature}.edit",
            "{$feature}.delete"
        ]);
    }

    /**
     * Get permissions grouped by feature
     */
    public static function getPermissionsByFeature(): array
    {
        if (!Auth::check()) {
            return [];
        }

        $user = Auth::user();
        $userPermissions = $user->getAllPermissions()->pluck('name')->toArray();
        
        $permissionsByFeature = [];
        
        foreach ($userPermissions as $permission) {
            $parts = explode('.', $permission);
            if (count($parts) >= 2) {
                $feature = $parts[0];
                $action = implode('.', array_slice($parts, 1));
                
                if (!isset($permissionsByFeature[$feature])) {
                    $permissionsByFeature[$feature] = [];
                }
                
                $permissionsByFeature[$feature][] = $action;
            }
        }
        
        return $permissionsByFeature;
    }

    /**
     * Feature-specific permission checkers
     */
    public static function dashboard(): object
    {
        return (object) [
            'view' => Auth::check() && Auth::user()->hasPermissionTo('dashboard.view'),
            'analytics' => Auth::check() && Auth::user()->hasPermissionTo('dashboard.analytics'),
            'statistics' => Auth::check() && Auth::user()->hasPermissionTo('dashboard.statistics'),
            'charts' => Auth::check() && Auth::user()->hasPermissionTo('dashboard.charts'),
        ];
    }

    public static function users(): object
    {
        return (object) [
            'view' => Auth::check() && Auth::user()->hasPermissionTo('user.view'),
            'create' => Auth::check() && Auth::user()->hasPermissionTo('user.create'),
            'edit' => Auth::check() && Auth::user()->hasPermissionTo('user.edit'),
            'delete' => Auth::check() && Auth::user()->hasPermissionTo('user.delete'),
            'manage' => Auth::check() && Auth::user()->hasPermissionTo('user.manage'),
            'profile_edit' => Auth::check() && Auth::user()->hasPermissionTo('user.profile.edit'),
            'profile_view' => Auth::check() && Auth::user()->hasPermissionTo('user.profile.view'),
            'password_change' => Auth::check() && Auth::user()->hasPermissionTo('user.password.change'),
            'two_factor_enable' => Auth::check() && Auth::user()->hasPermissionTo('user.two-factor.enable'),
            'two_factor_disable' => Auth::check() && Auth::user()->hasPermissionTo('user.two-factor.disable'),
            'api_keys_view' => Auth::check() && Auth::user()->hasPermissionTo('user.api-keys.view'),
            'api_keys_create' => Auth::check() && Auth::user()->hasPermissionTo('user.api-keys.create'),
            'api_keys_delete' => Auth::check() && Auth::user()->hasPermissionTo('user.api-keys.delete'),
        ];
    }

    public static function capturedData(): object
    {
        return (object) [
            'view' => Auth::check() && Auth::user()->hasPermissionTo('captured_data.view'),
            'create' => Auth::check() && Auth::user()->hasPermissionTo('captured_data.create'),
            'edit' => Auth::check() && Auth::user()->hasPermissionTo('captured_data.edit'),
            'delete' => Auth::check() && Auth::user()->hasPermissionTo('captured_data.delete'),
            'manage' => Auth::check() && Auth::user()->hasPermissionTo('captured_data.manage'),
            'export' => Auth::check() && Auth::user()->hasPermissionTo('captured_data.export'),
            'search' => Auth::check() && Auth::user()->hasPermissionTo('captured_data.search'),
            'filter' => Auth::check() && Auth::user()->hasPermissionTo('captured_data.filter'),
            'summarize' => Auth::check() && Auth::user()->hasPermissionTo('captured_data.summarize'),
            'analyze' => Auth::check() && Auth::user()->hasPermissionTo('captured_data.analyze'),
            'bulk_actions' => Auth::check() && Auth::user()->hasPermissionTo('captured_data.bulk-actions'),
        ];
    }

    public static function keywords(): object
    {
        return (object) [
            'view' => Auth::check() && Auth::user()->hasPermissionTo('keyword.view'),
            'create' => Auth::check() && Auth::user()->hasPermissionTo('keyword.create'),
            'edit' => Auth::check() && Auth::user()->hasPermissionTo('keyword.edit'),
            'delete' => Auth::check() && Auth::user()->hasPermissionTo('keyword.delete'),
            'manage' => Auth::check() && Auth::user()->hasPermissionTo('keyword.manage'),
            'bulk_import' => Auth::check() && Auth::user()->hasPermissionTo('keyword.bulk-import'),
            'bulk_export' => Auth::check() && Auth::user()->hasPermissionTo('keyword.bulk-export'),
            'search' => Auth::check() && Auth::user()->hasPermissionTo('keyword.search'),
            'analytics' => Auth::check() && Auth::user()->hasPermissionTo('keyword.analytics'),
        ];
    }

    public static function competitors(): object
    {
        return (object) [
            'view' => Auth::check() && Auth::user()->hasPermissionTo('competitor.view'),
            'create' => Auth::check() && Auth::user()->hasPermissionTo('competitor.create'),
            'edit' => Auth::check() && Auth::user()->hasPermissionTo('competitor.edit'),
            'delete' => Auth::check() && Auth::user()->hasPermissionTo('competitor.delete'),
            'manage' => Auth::check() && Auth::user()->hasPermissionTo('competitor.manage'),
            'relationship_edit' => Auth::check() && Auth::user()->hasPermissionTo('competitor.relationship.edit'),
            'bulk_import' => Auth::check() && Auth::user()->hasPermissionTo('competitor.bulk-import'),
            'bulk_export' => Auth::check() && Auth::user()->hasPermissionTo('competitor.bulk-export'),
            'crawl_config' => Auth::check() && Auth::user()->hasPermissionTo('competitor.crawl-config'),
        ];
    }

    public static function alerts(): object
    {
        return (object) [
            'view' => Auth::check() && Auth::user()->hasPermissionTo('alert.view'),
            'create' => Auth::check() && Auth::user()->hasPermissionTo('alert.create'),
            'edit' => Auth::check() && Auth::user()->hasPermissionTo('alert.edit'),
            'delete' => Auth::check() && Auth::user()->hasPermissionTo('alert.delete'),
            'manage' => Auth::check() && Auth::user()->hasPermissionTo('alert.manage'),
            'mark_read' => Auth::check() && Auth::user()->hasPermissionTo('alert.mark-read'),
            'mark_unread' => Auth::check() && Auth::user()->hasPermissionTo('alert.mark-unread'),
            'conditions_view' => Auth::check() && Auth::user()->hasPermissionTo('alert.conditions.view'),
            'conditions_create' => Auth::check() && Auth::user()->hasPermissionTo('alert.conditions.create'),
            'conditions_edit' => Auth::check() && Auth::user()->hasPermissionTo('alert.conditions.edit'),
            'conditions_delete' => Auth::check() && Auth::user()->hasPermissionTo('alert.conditions.delete'),
            'notifications_email' => Auth::check() && Auth::user()->hasPermissionTo('alert.notifications.email'),
            'notifications_sms' => Auth::check() && Auth::user()->hasPermissionTo('alert.notifications.sms'),
        ];
    }

    public static function api(): object
    {
        return (object) [
            'access' => Auth::check() && Auth::user()->hasPermissionTo('api.access'),
            'crawler_read' => Auth::check() && Auth::user()->hasPermissionTo('api.crawler.read'),
            'crawler_write' => Auth::check() && Auth::user()->hasPermissionTo('api.crawler.write'),
            'dashboard_read' => Auth::check() && Auth::user()->hasPermissionTo('api.dashboard.read'),
            'data_read' => Auth::check() && Auth::user()->hasPermissionTo('api.data.read'),
            'data_write' => Auth::check() && Auth::user()->hasPermissionTo('api.data.write'),
        ];
    }

    public static function crawler(): object
    {
        return (object) [
            'view' => Auth::check() && Auth::user()->hasPermissionTo('crawler.view'),
            'configure' => Auth::check() && Auth::user()->hasPermissionTo('crawler.configure'),
            'start' => Auth::check() && Auth::user()->hasPermissionTo('crawler.start'),
            'stop' => Auth::check() && Auth::user()->hasPermissionTo('crawler.stop'),
            'schedule' => Auth::check() && Auth::user()->hasPermissionTo('crawler.schedule'),
            'logs_view' => Auth::check() && Auth::user()->hasPermissionTo('crawler.logs.view'),
            'statistics' => Auth::check() && Auth::user()->hasPermissionTo('crawler.statistics'),
        ];
    }
}
