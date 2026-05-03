<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Permission;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create roles
        $superAdmin = Role::create(['name' => 'Super Admin']);
        $admin = Role::create(['name' => 'Admin']);
        $manager = Role::create(['name' => 'Manager']);
        $analyst = Role::create(['name' => 'Analyst']);
        $viewer = Role::create(['name' => 'Viewer']);

        // Super Admin gets all permissions
        $superAdmin->givePermissionTo(Permission::all());

        // Admin gets most permissions except system-level ones
        $admin->givePermissionTo([
            // Dashboard
            'dashboard.view', 'dashboard.analytics', 'dashboard.statistics', 'dashboard.charts',
            
            // Users
            'user.view', 'user.create', 'user.edit', 'user.delete', 'user.manage',
            'user.profile.edit', 'user.profile.view', 'user.password.change',
            
            // Roles & Permissions
            'role.view', 'role.create', 'role.edit', 'role.delete', 'role.manage',
            'role.assign', 'role.revoke', 'permission.view', 'permission.assign', 'permission.revoke',
            
            // Categories
            'category.view', 'category.create', 'category.edit', 'category.delete', 'category.manage',
            'category.assign', 'category.bulk-import', 'category.bulk-export',
            
            // Keywords
            'keyword.view', 'keyword.create', 'keyword.edit', 'keyword.delete', 'keyword.manage',
            'keyword.bulk-import', 'keyword.bulk-export', 'keyword.search', 'keyword.analytics', 'keyword.crawl',
            
            // Competitors
            'competitor.view', 'competitor.create', 'competitor.edit', 'competitor.delete', 'competitor.manage',
            'competitor.relationship.edit', 'competitor.bulk-import', 'competitor.bulk-export', 'competitor.crawl-config', 'competitor.crawl',
            
            // Captured Data
            'captured_data.view', 'captured_data.create', 'captured_data.edit', 'captured_data.delete', 'captured_data.manage',
            'captured_data.export', 'captured_data.search', 'captured_data.filter', 'captured_data.summarize',
            'captured_data.analyze', 'captured_data.bulk-actions',
            
            // Alerts
            'alert.view', 'alert.create', 'alert.edit', 'alert.delete', 'alert.manage',
            'alert.mark-read', 'alert.mark-unread', 'alert_conditions.view', 'alert_conditions.create',
            'alert_conditions.edit', 'alert_conditions.delete', 'alert.notifications.email',
            
            // Reports
            'report.view', 'report.create', 'report.edit', 'report.delete', 'report.manage',
            'report.export', 'report.schedule', 'report.share', 'report.templates.view',
            'report.templates.create', 'report.templates.edit',
            
            // Data Sharing
            'data_share.view', 'data_share.create', 'data_share.edit', 'data_share.delete', 'data_share.manage',
            'data_share.public-links', 'data_share.permissions.edit',
            
            // Services
            'service.view', 'service.create', 'service.edit', 'service.delete', 'service.manage',
            'service.assign-users', 'service.assign-manager', 'service.bulk-import', 'service.bulk-export',
            
            // services
            'service.view', 'service.create', 'service.edit', 'service.delete', 'service.manage',
            'service.assign-users',
            
            // Configuration Features
            'geographic_focus.view', 'geographic_focus.create', 'geographic_focus.edit', 'geographic_focus.delete', 'geographic_focus.manage',
            'language.view', 'language.create', 'language.edit', 'language.delete', 'language.manage',
            'source_preference.view', 'source_preference.create', 'source_preference.edit', 'source_preference.delete', 'source_preference.manage',
            'source_exclusion.view', 'source_exclusion.create', 'source_exclusion.edit', 'source_exclusion.delete', 'source_exclusion.manage',
            
            // Crawler
            'crawler.view', 'crawler.configure', 'crawler.start', 'crawler.stop', 'crawler.schedule', 'crawler.logs.view', 'crawler.statistics',
            'crawler.api.start', 'crawler.api.stop', 'crawler.api.status',
            'crawler.jobs.view', 'crawler.jobs.manage', 'crawler.jobs.cancel', 'crawler.resources.view',
            
            // API Access
            'api.access', 'api.crawler.read', 'api.crawler.write', 'api.dashboard.read', 'api.data.read', 'api.data.write',
            
            // Configuration
            'configuration.view', 'configuration.manage', 'configuration.general', 'configuration.security',
            'configuration.integrations', 'configuration.notifications', 'configuration.api', 'configuration.crawling',
            
            // Summarization
            'summarization.view', 'summarization.create', 'summarization.logs.view', 'summarization.configure',
            
            // Settings
            'settings.view', 'settings.manage',
        ]);

        // Manager gets management permissions for their domain
        $manager->givePermissionTo([
            // Dashboard
            'dashboard.view', 'dashboard.analytics', 'dashboard.statistics',
            
            // Users (limited)
            'user.view', 'user.edit', 'user.profile.edit', 'user.profile.view',
            
            // Categories
            'category.view', 'category.create', 'category.edit', 'category.manage',
            'category.assign', 'category.bulk-import', 'category.bulk-export',
            
            // Keywords
            'keyword.view', 'keyword.create', 'keyword.edit', 'keyword.delete', 'keyword.manage',
            'keyword.bulk-import', 'keyword.bulk-export', 'keyword.search', 'keyword.analytics', 'keyword.crawl',
            
            // Competitors
            'competitor.view', 'competitor.create', 'competitor.edit', 'competitor.delete', 'competitor.manage',
            'competitor.relationship.edit', 'competitor.bulk-import', 'competitor.bulk-export', 'competitor.crawl',
            
            // Captured Data
            'captured_data.view', 'captured_data.create', 'captured_data.edit', 'captured_data.manage',
            'captured_data.export', 'captured_data.search', 'captured_data.filter', 'captured_data.summarize',
            'captured_data.analyze', 'captured_data.bulk-actions',
            
            // Alerts
            'alert.view', 'alert.create', 'alert.edit', 'alert.manage', 'alert.mark-read', 'alert.mark-unread',
            'alert_conditions.view', 'alert_conditions.create', 'alert_conditions.edit', 'alert.notifications.email',
            
            // Reports
            'report.view', 'report.create', 'report.edit', 'report.manage', 'report.export', 'report.schedule',
            'report.share', 'report.templates.view', 'report.templates.create', 'report.templates.edit',
            
            // Data Sharing
            'data_share.view', 'data_share.create', 'data_share.edit', 'data_share.manage',
            'data_share.public-links', 'data_share.permissions.edit',
            
            // Services (limited)
            'service.view',
            
            // services
            'service.view',
            
            // Configuration Features (limited)
            'geographic_focus.view', 'geographic_focus.create', 'geographic_focus.edit',
            'language.view', 'language.create', 'language.edit',
            'source_preference.view', 'source_preference.create', 'source_preference.edit',
            'source_exclusion.view', 'source_exclusion.create', 'source_exclusion.edit',
            
            // Crawler (limited)
            'crawler.view', 'crawler.configure', 'crawler.logs.view', 'crawler.statistics',
            'crawler.api.status', 'crawler.jobs.view', 'crawler.resources.view',
            
            // API Access (limited)
            'api.access', 'api.dashboard.read', 'api.data.read',
            
            // Summarization
            'summarization.view', 'summarization.create', 'summarization.logs.view',
            
            // Configuration (limited)
            'configuration.view', 'configuration.manage', 'configuration.general', 'configuration.notifications',
        ]);

        // Analyst gets operational permissions
        $analyst->givePermissionTo([
            // Dashboard
            'dashboard.view', 'dashboard.analytics', 'dashboard.statistics',
            
            // Categories
            'category.view',
            
            // Keywords
            'keyword.view', 'keyword.create', 'keyword.edit', 'keyword.manage',
            'keyword.search', 'keyword.analytics', 'keyword.crawl',
            
            // Competitors
            'competitor.view', 'competitor.create', 'competitor.edit', 'competitor.manage',
            'competitor.relationship.edit', 'competitor.crawl',
            
            // Captured Data
            'captured_data.view', 'captured_data.create', 'captured_data.edit', 'captured_data.export',
            'captured_data.search', 'captured_data.filter', 'captured_data.summarize', 'captured_data.analyze',
            
            // Alerts
            'alert.view', 'alert.create', 'alert.edit', 'alert.mark-read', 'alert.mark-unread',
            'alert_conditions.view', 'alert.notifications.email',
            
            // Reports
            'report.view', 'report.create', 'report.export', 'report.templates.view',
            
            // Data Sharing
            'data_share.view', 'data_share.create',
            
            // Configuration Features (view only)
            'geographic_focus.view', 'language.view', 'source_preference.view', 'source_exclusion.view',
            
            // Crawler (view only)
            'crawler.view', 'crawler.logs.view', 'crawler.statistics',
            'crawler.jobs.view', 'crawler.resources.view',
            
            // API Access (limited)
            'api.access', 'api.dashboard.read', 'api.data.read',
            
            // Summarization
            'summarization.view', 'summarization.create', 'summarization.logs.view',
            
            // User profile
            'user.profile.view', 'user.profile.edit', 'user.password.change',
        ]);

        // Viewer gets read-only permissions
        $viewer->givePermissionTo([
            // Dashboard
            'dashboard.view', 'dashboard.analytics', 'dashboard.statistics',
            
            // Categories
            'category.view',
            
            // Keywords
            'keyword.view', 'keyword.search',
            
            // Competitors
            'competitor.view',
            
            // Captured Data
            'captured_data.view', 'captured_data.search', 'captured_data.filter', 'captured_data.export',
            
            // Alerts
            'alert.view', 'alert.mark-read', 'alert_conditions.view',
            
            // Reports
            'report.view', 'report.templates.view',
            
            // Data Sharing
            'data_share.view',
            
            // Configuration Features (view only)
            'geographic_focus.view', 'language.view', 'source_preference.view', 'source_exclusion.view',
            
            // Crawler (view only)
            'crawler.view', 'crawler.logs.view', 'crawler.statistics',
            'crawler.jobs.view', 'crawler.resources.view',
            
            // API Access (very limited)
            'api.access', 'api.dashboard.read',
            
            // Summarization (view only)
            'summarization.view', 'summarization.logs.view',
            
            // User profile
            'user.profile.view', 'user.profile.edit', 'user.password.change',
        ]);

        $this->command->info('Roles created and permissions assigned successfully!');
    }
}
