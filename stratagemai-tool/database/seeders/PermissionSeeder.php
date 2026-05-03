<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Permission;
use App\Models\Role;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Define all permissions for the system
        $permissions = [
            // Dashboard
            'dashboard.view',
            'dashboard.analytics',
            'dashboard.statistics',
            'dashboard.charts',
            
            // Users
            'user.view',
            'user.create',
            'user.edit',
            'user.delete',
            'user.manage',
            'user.profile.edit',
            'user.profile.view',
            'user.password.change',
            'user.two-factor.enable',
            'user.two-factor.disable',
            'user.api-keys.view',
            'user.api-keys.create',
            'user.api-keys.delete',
            
            // Roles & Permissions
            'role.view',
            'role.create',
            'role.edit',
            'role.delete',
            'role.manage',
            'role.assign',
            'role.revoke',
            'permission.view',
            'permission.assign',
            'permission.revoke',
            
            // Categories
            'category.view',
            'category.create',
            'category.edit',
            'category.delete',
            'category.manage',
            'category.assign',
            'category.bulk-import',
            'category.bulk-export',
            
            // Keywords
            'keyword.view',
            'keyword.create',
            'keyword.edit',
            'keyword.delete',
            'keyword.manage',
            'keyword.bulk-import',
            'keyword.bulk-export',
            'keyword.search',
            'keyword.analytics',
            'keyword.crawl',
            
            // Competitors
            'competitor.view',
            'competitor.create',
            'competitor.edit',
            'competitor.delete',
            'competitor.manage',
            'competitor.relationship.edit',
            'competitor.bulk-import',
            'competitor.bulk-export',
            'competitor.crawl-config',
            'competitor.crawl',
            
            // Captured Data
            'captured_data.view',
            'captured_data.create',
            'captured_data.edit',
            'captured_data.delete',
            'captured_data.manage',
            'captured_data.export',
            'captured_data.search',
            'captured_data.filter',
            'captured_data.summarize',
            'captured_data.analyze',
            'captured_data.bulk-actions',

            'summarization_logs.view',
            'summarization_logs.delete',
            
            // Alerts
            'alert.view',
            'alert.create',
            'alert.edit',
            'alert.delete',
            'alert.manage',
            'alert.mark-read',
            'alert.mark-unread',
            'alert_conditions.view',
            'alert_conditions.create',
            'alert_conditions.edit',
            'alert_conditions.delete',
            'alert.notifications.email',
            'alert.notifications.sms',
            
            // Reports
            'report.view',
            'report.create',
            'report.edit',
            'report.delete',
            'report.manage',
            'report.export',
            'report.schedule',
            'report.share',
            'report.templates.view',
            'report.templates.create',
            'report.templates.edit',
            
            // Data Sharing
            'data_share.view',
            'data_share.create',
            'data_share.edit',
            'data_share.delete',
            'data_share.manage',
            'data_share.public-links',
            'data_share.permissions.edit',
            
            // Services
            'service.view',
            'service.create',
            'service.edit',
            'service.delete',
            'service.manage',
            'service.assign-users',
            'service.assign-manager',
            'service.bulk-import',
            'service.bulk-export',
            
            // Source
            'source.view',
            'source.create',
            'source.edit',
            'source.delete',
            'source.manage',
            
            // Geographic Focus
            'geographic_focus.view',
            'geographic_focus.create',
            'geographic_focus.edit',
            'geographic_focus.delete',
            'geographic_focus.manage',
            
            // Languages
            'language.view',
            'language.create',
            'language.edit',
            'language.delete',
            'language.manage',
            
            // Source Preferences
            'source_preference.view',
            'source_preference.create',
            'source_preference.edit',
            'source_preference.delete',
            'source_preference.manage',
            
            // Source Exclusions
            'source_exclusion.view',
            'source_exclusion.create',
            'source_exclusion.edit',
            'source_exclusion.delete',
            'source_exclusion.manage',
            
            // Crawler Configuration
            'crawler.view',
            'crawler.configure',
            'crawler.start',
            'crawler.stop',
            'crawler.schedule',
            'crawler.logs.view',
            'crawler.statistics',
            'crawler.api.start',
            'crawler.api.stop',
            'crawler.api.status',
            'crawler.jobs.view',
            'crawler.jobs.manage',
            'crawler.jobs.cancel',
            'crawler.resources.view',
            
            // API Access
            'api.access',
            'api.crawler.read',
            'api.crawler.write',
            'api.dashboard.read',
            'api.data.read',
            'api.data.write',
            
            // Configuration
            'configuration.view',
            'configuration.manage',
            'configuration.general',
            'configuration.security',
            'configuration.integrations',
            'configuration.notifications',
            'configuration.api',
            'configuration.system',
            'configuration.crawling',
            
            // Summarization
            'summarization.view',
            'summarization.create',
            'summarization.logs.view',
            'summarization.configure',
            
            // Admin functions
            'admin',
            'settings.view',
            'settings.manage',
            'system.backup',
            'system.restore',
            'system.maintenance',
            'system.logs.view',
            'system.health.view',
        ];

        // Create permissions
        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        $this->command->info('Permissions created successfully!');
    }
}
