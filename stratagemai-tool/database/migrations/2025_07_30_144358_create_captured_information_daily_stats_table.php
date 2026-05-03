<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Check if table exists before creating to prevent errors if re-running partially failed migration
        if (!Schema::hasTable('captured_information_daily_stats')) {
            Schema::create('captured_information_daily_stats', function (Blueprint $table) {
                $table->id(); // Primary key
                $table->unsignedBigInteger('service_id')->nullable(); // Matches service_id in captured_information
                $table->date('stat_date'); // The date this statistic represents
                $table->unsignedBigInteger('total_count')->default(0); // Total captures for this service/date

                // Add timestamps
                $table->timestamps(); // Adds created_at and updated_at
            });
        }

        // Check if indexes exist before creating them
        // Use table name prefix in index names for uniqueness in PostgreSQL
        if (!Schema::hasTable('captured_information_daily_stats')) { // Ensure table exists before checking indexes
            // This check is a bit redundant now, but good practice if modifying existing tables
        }

        // Check and create indexes only if they don't exist
        if (!Schema::hasColumn('captured_information_daily_stats', 'service_id') || !Schema::hasColumn('captured_information_daily_stats', 'stat_date')) {
            // This check is less relevant for a new table creation migration,
            // but included for robustness if the table existed partially.
        } else {

            // Create indexes with UNIQUE names for PostgreSQL
            // Using table name prefix is a common way to achieve this.
            Schema::table('captured_information_daily_stats', function (Blueprint $table) {
                // Check if index exists before creating (PostgreSQL specific check within table modification)
                // Laravel doesn't have a direct Schema::hasIndex. We rely on unique naming or try/catch if needed.
                // The safest way in a migration is to use unique names.

                // Create index 'captured_information_daily_stats_service_id_stat_date_index'
                $table->index(['service_id', 'stat_date'], 'ci_daily_stats_service_date_idx'); // Unique name

                // Create index 'captured_information_daily_stats_stat_date_index'
                $table->index(['stat_date'], 'ci_daily_stats_stat_date_idx'); // Unique name
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('captured_information_daily_stats');
    }
};
