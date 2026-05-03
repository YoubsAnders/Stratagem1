<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Department;
use App\Models\Service;
use Illuminate\Support\Facades\Hash;
use App\Models\Role;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $services = Service::all();
        $roles = Role::all();
        
        // Get specific services for assignment
        $corpService = $services->where('code', 'CORP')->first();
        $entService = $services->where('code', 'ENT')->first();
        $proService = $services->where('code', 'PRO')->first();
        $techService = $services->where('code', 'TECH')->first();
        $healthService = $services->where('code', 'HEALTH')->first();
        $finService = $services->where('code', 'FIN')->first();

        // Create Super Admin (no service_id - can access all services)
        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@stratagemai.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'phone' => '+1234567890',
                'job_title' => 'System Administrator',
                'is_active' => true,
                'email_verified_at' => now(),
                'service_id' => null, // Super admin can access all services
            ]
        );
        if (!$superAdmin->hasRole('Super Admin')) {
            $superAdmin->roles()->detach();
            $superAdmin->assignRole('Super Admin');
        }

        // Create Admin (assigned to Corporate service)
        $admin = User::updateOrCreate(
            ['email' => 'admin@stratagemai.com'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
                'phone' => '+1234567891',
                'job_title' => 'System Administrator',
                'is_active' => true,
                'email_verified_at' => now(),
                'service_id' => $corpService?->id,
            ]
        );
        if (!$admin->hasRole('Admin')) {
            $admin->roles()->detach();
            $admin->assignRole('Admin');
        }

        // Create Managers
        $biManager = User::updateOrCreate(
            ['email' => 'bi.manager@stratagemai.com'],
            [
                'name' => 'BI Manager',
                'password' => Hash::make('password'),
                'phone' => '+1234567892',
                'job_title' => 'Business Intelligence Manager',
                'is_active' => true,
                'email_verified_at' => now(),
                'service_id' => $entService?->id,
            ]
        );
        if (!$biManager->hasRole('Manager')) {
            $biManager->roles()->detach();
            $biManager->assignRole('Manager');
        }

        $marketingManager = User::updateOrCreate(
            ['email' => 'marketing.manager@stratagemai.com'],
            [
                'name' => 'Marketing Manager',
                'password' => Hash::make('password'),
                'phone' => '+1234567893',
                'job_title' => 'Marketing Manager',
                'is_active' => true,
                'email_verified_at' => now(),
                'service_id' => $proService?->id,
            ]
        );
        if (!$marketingManager->hasRole('Manager')) {
            $marketingManager->roles()->detach();
            $marketingManager->assignRole('Manager');
        }

        // Create Analysts
        $competitiveAnalyst = User::updateOrCreate(
            ['email' => 'competitive.analyst@stratagemai.com'],
            [
                'name' => 'Competitive Analyst',
                'password' => Hash::make('password'),
                'phone' => '+1234567894',
                'job_title' => 'Competitive Intelligence Analyst',
                'is_active' => true,
                'email_verified_at' => now(),
                'service_id' => $entService?->id,
            ]
        );
        if (!$competitiveAnalyst->hasRole('Analyst')) {
            $competitiveAnalyst->roles()->detach();
            $competitiveAnalyst->assignRole('Analyst');
        }

        $marketingAnalyst = User::updateOrCreate(
            ['email' => 'marketing.analyst@stratagemai.com'],
            [
                'name' => 'Marketing Analyst',
                'password' => Hash::make('password'),
                'phone' => '+1234567895',
                'job_title' => 'Marketing Data Analyst',
                'is_active' => true,
                'email_verified_at' => now(),
                'service_id' => $proService?->id,
            ]
        );
        if (!$marketingAnalyst->hasRole('Analyst')) {
            $marketingAnalyst->roles()->detach();
            $marketingAnalyst->assignRole('Analyst');
        }

        $salesAnalyst = User::updateOrCreate(
            ['email' => 'sales.analyst@stratagemai.com'],
            [
                'name' => 'Sales Analyst',
                'password' => Hash::make('password'),
                'phone' => '+1234567896',
                'job_title' => 'Sales Intelligence Analyst',
                'is_active' => true,
                'email_verified_at' => now(),
                'service_id' => $techService?->id,
            ]
        );
        if (!$salesAnalyst->hasRole('Analyst')) {
            $salesAnalyst->roles()->detach();
            $salesAnalyst->assignRole('Analyst');
        }

        // Create Viewers
        $salesViewer = User::updateOrCreate(
            ['email' => 'sales.viewer@stratagemai.com'],
            [
                'name' => 'Sales Viewer',
                'password' => Hash::make('password'),
                'phone' => '+1234567897',
                'job_title' => 'Sales Representative',
                'is_active' => true,
                'email_verified_at' => now(),
                'service_id' => $healthService?->id,
            ]
        );
        if (!$salesViewer->hasRole('Viewer')) {
            $salesViewer->roles()->detach();
            $salesViewer->assignRole('Viewer');
        }

        $executiveViewer = User::updateOrCreate(
            ['email' => 'executive.viewer@stratagemai.com'],
            [
                'name' => 'Executive Viewer',
                'password' => Hash::make('password'),
                'phone' => '+1234567898',
                'job_title' => 'Executive Assistant',
                'is_active' => true,
                'email_verified_at' => now(),
                'service_id' => $finService?->id,
            ]
        );
        if (!$executiveViewer->hasRole('Viewer')) {
            $executiveViewer->roles()->detach();
            $executiveViewer->assignRole('Viewer');
        }

        // Create test user
        $testUser = User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make('password'),
                'phone' => '+1234567899',
                'job_title' => 'Test User',
                'is_active' => true,
                'email_verified_at' => now(),
                'service_id' => $corpService?->id,
            ]
        );
        if (!$testUser->hasRole('Analyst')) {
            $testUser->roles()->detach();
            $testUser->assignRole('Analyst');
        }

        // Update department managers
        $biDept = $services->where('code', 'CORP')->first();
        if ($biDept) {
            $biDept->update(['manager_id' => $biManager->id]);
        }

        $marketingDept = $services->where('code', 'ENV')->first();
        if ($marketingDept) {
            $marketingDept->update(['manager_id' => $marketingManager->id]);
        }

        $this->command->info('Users created successfully!');
    }
}
