# Granular Permissions Implementation Guide

This guide explains how to use the newly implemented granular permission system in the StratagemAI application.

## Overview

The system now includes **155 granular permissions** across **22 feature categories**, providing fine-grained access control for every aspect of the application.

## Permission Structure

Permissions follow the pattern: `{feature}.{action}[.{sub-action}]`

Examples:
- `dashboard.view`
- `user.profile.edit`
- `captured_data.bulk-actions`
- `alert.conditions.create`

## Using Permissions in Blade Templates

### Basic Permission Checks
```blade
@can('user.create')
    <button wire:click="createUser">Add User</button>
@endcan

@canany(['user.edit', 'user.delete'])
    <div class="action-buttons">
        @can('user.edit')
            <button>Edit</button>
        @endcan
        @can('user.delete')
            <button>Delete</button>
        @endcan
    </div>
@endcanany
```

### Using Permission Helper in Views
```blade
@if(PermissionHelper::users()->create)
    <button>Create User</button>
@endif

@if(PermissionHelper::capturedData()->export)
    <button wire:click="export">Export Data</button>
@endif
```

### Custom Blade Directives
```blade
@canany_permissions(['user.edit', 'user.delete', 'user.manage'])
    <div class="admin-actions">...</div>
@endcanany_permissions

@canall_permissions(['captured_data.view', 'captured_data.export'])
    <button>View & Export Data</button>
@endcanall_permissions
```

## Using Permissions in Livewire Components

### Authorization in Component Methods
```php
public function createUser()
{
    $this->authorize('user.create');
    // ... create user logic
}

public function exportData()
{
    $this->authorize('captured_data.export');
    // ... export logic
}

public function bulkDelete()
{
    $this->authorize('captured_data.bulk-actions');
    // ... bulk delete logic
}
```

### Mount Method Authorization
```php
public function mount()
{
    $this->authorize('captured_data.view');
}
```

### Using Permission Helper in Components
```php
use App\Helpers\PermissionHelper;

public function render()
{
    $userPermissions = PermissionHelper::users();
    $dataPermissions = PermissionHelper::capturedData();
    
    return view('livewire.component', [
        'canCreateUsers' => $userPermissions->create,
        'canExportData' => $dataPermissions->export,
    ]);
}
```

## Using Permissions in Controllers

### Route-Level Middleware
```php
// In routes/web.php
Route::get('/users', UserController::class)->middleware('permission:user.view');
Route::post('/users', [UserController::class, 'store'])->middleware('permission:user.create');
```

### Controller Method Authorization
```php
public function index()
{
    $this->authorize('user.view');
    // ... logic
}

public function create()
{
    $this->authorize('user.create');
    // ... logic
}

public function changePassword(User $user)
{
    $this->authorize('user.password.change');
    // ... logic
}
```

### Using Permission Helper in Controllers
```php
use App\Helpers\PermissionHelper;

public function dashboard()
{
    $permissions = PermissionHelper::getPermissionsByFeature();
    $dashboardPerms = PermissionHelper::dashboard();
    
    return view('dashboard', compact('permissions', 'dashboardPerms'));
}
```

## API Route Permissions

### API Middleware
```php
// In routes/api.php
Route::middleware(['auth:sanctum', 'permission:api.access'])->group(function () {
    Route::get('/data', function () {
        // Requires api.access permission
    })->middleware('permission:api.data.read');
    
    Route::post('/data', function () {
        // Requires api.access + api.data.write permissions
    })->middleware('permission:api.data.write');
});
```

## Permission Helper Methods

### Check Any Permission
```php
if (PermissionHelper::hasAnyPermission(['user.edit', 'user.delete'])) {
    // User has at least one of these permissions
}
```

### Check All Permissions
```php
if (PermissionHelper::hasAllPermissions(['captured_data.view', 'captured_data.export'])) {
    // User has all these permissions
}
```

### Get Feature Permission Level
```php
$userPermissions = PermissionHelper::getFeaturePermissionLevel('user');
// Returns array like: ['view', 'create', 'edit'] - permissions user has for users feature
```

### Check if User Can Manage Feature
```php
if (PermissionHelper::canManageFeature('competitor')) {
    // User has view, create, edit, and delete permissions for competitors
}
```

### Get All Permissions by Feature
```php
$permissionsByFeature = PermissionHelper::getPermissionsByFeature();
/* Returns array like:
[
    'user' => ['view', 'create', 'edit'],
    'captured-data' => ['view', 'export', 'summarize'],
    // ... other features
]
*/
```

## Feature-Specific Permission Objects

### Dashboard Permissions
```php
$dash = PermissionHelper::dashboard();
if ($dash->analytics) {
    // Show analytics charts
}
if ($dash->charts) {
    // Show dashboard charts
}
```

### User Management Permissions
```php
$users = PermissionHelper::users();
if ($users->create) {
    // Show create user button
}
if ($users->api_keys_view) {
    // Show API keys section
}
if ($users->two_factor_enable) {
    // Show 2FA setup option
}
```

### Captured Data Permissions
```php
$data = PermissionHelper::capturedData();
if ($data->summarize) {
    // Show AI summarization option
}
if ($data->bulk_actions) {
    // Show bulk action buttons
}
if ($data->analyze) {
    // Show analysis features
}
```

## Complete Feature Permission List

### Dashboard (4 permissions)
- `dashboard.view` - View dashboard
- `dashboard.analytics` - Access analytics
- `dashboard.statistics` - View statistics
- `dashboard.charts` - View charts

### Users (13 permissions)
- `user.view` - View users
- `user.create` - Create users
- `user.edit` - Edit users
- `user.delete` - Delete users
- `user.manage` - Manage users
- `user.profile.edit` - Edit own profile
- `user.profile.view` - View own profile
- `user.password.change` - Change passwords
- `user.two-factor.enable` - Enable 2FA
- `user.two-factor.disable` - Disable 2FA
- `user.api-keys.view` - View API keys
- `user.api-keys.create` - Create API keys
- `user.api-keys.delete` - Delete API keys

### Captured Data (11 permissions)
- `captured_data.view` - View captured data
- `captured_data.create` - Create captured data entries
- `captured_data.edit` - Edit captured data
- `captured_data.delete` - Delete captured data
- `captured_data.manage` - Manage captured data
- `captured_data.export` - Export captured data
- `captured_data.search` - Search captured data
- `captured_data.filter` - Filter captured data
- `captured_data.summarize` - AI summarization
- `captured_data.analyze` - Analyze captured data
- `captured_data.bulk-actions` - Bulk operations

### Keywords (9 permissions)
- `keyword.view` - View keywords
- `keyword.create` - Create keywords
- `keyword.edit` - Edit keywords
- `keyword.delete` - Delete keywords
- `keyword.manage` - Manage keywords
- `keyword.bulk-import` - Bulk import keywords
- `keyword.bulk-export` - Bulk export keywords
- `keyword.search` - Search keywords
- `keyword.analytics` - Keyword analytics

### Competitors (9 permissions)
- `competitor.view` - View competitors
- `competitor.create` - Create competitors
- `competitor.edit` - Edit competitors
- `competitor.delete` - Delete competitors
- `competitor.manage` - Manage competitors
- `competitor.relationship.edit` - Edit relationships
- `competitor.bulk-import` - Bulk import
- `competitor.bulk-export` - Bulk export
- `competitor.crawl-config` - Configure crawling

### Alerts (13 permissions)
- `alert.view` - View alerts
- `alert.create` - Create alerts
- `alert.edit` - Edit alerts
- `alert.delete` - Delete alerts
- `alert.manage` - Manage alerts
- `alert.mark-read` - Mark as read
- `alert.mark-unread` - Mark as unread
- `alert.conditions.view` - View conditions
- `alert.conditions.create` - Create conditions
- `alert.conditions.edit` - Edit conditions
- `alert.conditions.delete` - Delete conditions
- `alert.notifications.email` - Email notifications
- `alert.notifications.sms` - SMS notifications

### API Access (6 permissions)
- `api.access` - Basic API access
- `api.crawler.read` - Read crawler data
- `api.crawler.write` - Write crawler data
- `api.dashboard.read` - Read dashboard data
- `api.data.read` - Read general data
- `api.data.write` - Write general data

### Crawler (7 permissions)
- `crawler.view` - View crawler status
- `crawler.configure` - Configure crawler
- `crawler.start` - Start crawler
- `crawler.stop` - Stop crawler
- `crawler.schedule` - Schedule crawler
- `crawler.logs.view` - View crawler logs
- `crawler.statistics` - View crawler stats

## Role-Based Permission Assignment

### Current Role Permissions:
- **Super Admin**: All 155 permissions
- **Admin**: 142 permissions (excludes system-level)
- **Manager**: 93 permissions (domain management)
- **Analyst**: 52 permissions (operational access)
- **Viewer**: 31 permissions (read-only access)

## Best Practices

1. **Always check permissions at the entry point** - In mount() methods for Livewire components
2. **Use specific permissions** - Use `captured_data.export` instead of just `captured_data.manage`
3. **Check permissions in both backend and frontend** - Backend for security, frontend for UX
4. **Use Permission Helper for complex checks** - Makes code more readable and maintainable
5. **Group related permissions** - Use `@canany` for multiple related permissions
6. **Test permission changes** - Always test with different role levels

## Migration from Basic Permissions

If updating existing code from basic permissions:

### Before:
```blade
@can('manage-users')
    <button>Edit User</button>
@endcan
```

### After:
```blade
@can('user.edit')
    <button>Edit User</button>
@endcan
```

### Before:
```php
$this->authorize('manage-data');
```

### After:
```php
$this->authorize('captured_data.edit');
// or for more specific actions:
$this->authorize('captured_data.summarize');
```

This granular system provides much better security and flexibility for managing user access to specific features within the StratagemAI application.
