<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Models\User;

class UpdateCapturedDataStats extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'captured-data:update-stats';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update cached statistics for captured data to improve dashboard performance';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Updating captured data statistics...');
        
        // Update global stats for super admins
        $this->updateGlobalStats();
        
        // Update service-specific stats for regular users
        $this->updateServiceStats();
        
        $this->info('Captured data statistics updated successfully!');
        
        return 0;
    }
    
    private function updateGlobalStats()
    {
        $this->info('Updating global statistics...');
        
        $globalStats = [
            'total' => DB::table('captured_information')->count(),
            'positive' => DB::table('captured_information')->where('sentiment', 'positive')->count(),
            'negative' => DB::table('captured_information')->where('sentiment', 'negative')->count(),
            'recent' => DB::table('captured_information')->where('date_captured', '>=', now()->subDay())->count(),
        ];
        
        // Cache for all super admin users
        $superAdminUsers = User::role('Super Admin')->get();
        foreach ($superAdminUsers as $user) {
            Cache::put('global_captured_data_stats_' . $user->id, $globalStats, 3600); // 1 hour
        }
        
        $this->info("Global stats: Total: {$globalStats['total']}, Positive: {$globalStats['positive']}, Negative: {$globalStats['negative']}, Recent: {$globalStats['recent']}");
    }
    
    private function updateServiceStats()
    {
        $this->info('Updating service-specific statistics...');
        
        // Get all services with users
        $services = DB::table('users')
            ->whereNotNull('service_id')
            ->distinct()
            ->pluck('service_id');
        
        foreach ($services as $serviceId) {
            $serviceStats = [
                'total' => DB::table('captured_information')->where('service_id', $serviceId)->count(),
                'positive' => DB::table('captured_information')->where('service_id', $serviceId)->where('sentiment', 'positive')->count(),
                'negative' => DB::table('captured_information')->where('service_id', $serviceId)->where('sentiment', 'negative')->count(),
                'recent' => DB::table('captured_information')->where('service_id', $serviceId)->where('date_captured', '>=', now()->subDay())->count(),
            ];
            
            // Cache for all users in this service
            $serviceUsers = User::where('service_id', $serviceId)->get();
            foreach ($serviceUsers as $user) {
                if (!$user->hasRole('Super Admin')) { // Don't override super admin cache
                    Cache::put('global_captured_data_stats_' . $user->id, $serviceStats, 3600); // 1 hour
                }
            }
            
            $this->info("Service {$serviceId} stats: Total: {$serviceStats['total']}, Positive: {$serviceStats['positive']}, Negative: {$serviceStats['negative']}, Recent: {$serviceStats['recent']}");
        }
    }
}
