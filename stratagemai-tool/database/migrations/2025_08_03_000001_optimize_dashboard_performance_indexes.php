<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Indicates if the migration should be run within a transaction.
     */
    public $withinTransaction = false;

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Helper function to create indexes safely
        $createIndexIfNotExists = function ($indexName, $columns, $type = 'btree', $tableName = 'captured_information') {
            $existingIndex = DB::select("
                SELECT 1 FROM pg_indexes
                WHERE tablename = ? AND indexname = ?
            ", [$tableName, $indexName]);

            if (empty($existingIndex)) {
                if ($type === 'btree') {
                    DB::statement("CREATE INDEX CONCURRENTLY {$indexName} ON {$tableName} ({$columns})");
                } elseif ($type === 'gin') {
                    DB::statement("CREATE INDEX CONCURRENTLY {$indexName} ON {$tableName} USING GIN ({$columns})");
                } elseif ($type === 'partial') {
                    DB::statement("CREATE INDEX CONCURRENTLY {$indexName} ON {$tableName} ({$columns}) WHERE is_processed = true");
                }
            }
        };

        // 1. Critical Performance Indexes for Dashboard Queries
        
        // Composite index for service + date range queries (most common pattern)
        $createIndexIfNotExists('idx_ci_service_date_captured_optimized', 'service_id, date_captured DESC');
        
        // Covering index for sentiment analysis with service filtering
        $createIndexIfNotExists('idx_ci_service_sentiment_date_covering', 'service_id, sentiment, date_captured DESC');
        
        // Optimized index for monitorable queries with service
        $createIndexIfNotExists('idx_ci_service_monitorable_date', 'service_id, monitorable_type, monitorable_id, date_captured DESC');
        
        // Source analysis optimization
        $createIndexIfNotExists('idx_ci_service_source_date_covering', 'service_id, source, date_captured DESC');
        
        // Date-only index for trends (when service_id is null)
        $createIndexIfNotExists('idx_ci_date_captured_desc', 'date_captured DESC');
        
        // Partial index for processed records only
        $createIndexIfNotExists('idx_ci_processed_service_date', 'service_id, date_captured DESC', 'partial');

        // 2. Optimize other related tables
        
        // Keywords table optimization
        Schema::table('keywords', function (Blueprint $table) {
            // Check if index doesn't exist before creating
            if (!$this->indexExists('keywords', 'idx_keywords_service_active_phrase')) {
                $table->index(['service_id', 'is_active', 'phrase'], 'idx_keywords_service_active_phrase');
            }
        });

        // Competitors table optimization
        Schema::table('competitors', function (Blueprint $table) {
            if (!$this->indexExists('competitors', 'idx_competitors_service_active_name')) {
                $table->index(['service_id', 'is_active', 'name'], 'idx_competitors_service_active_name');
            }
        });

        // Alerts table optimization for dashboard queries
        Schema::table('alerts', function (Blueprint $table) {
            if (!$this->indexExists('alerts', 'idx_alerts_user_service_read_created')) {
                $table->index(['user_id', 'service_id', 'is_read', 'created_at'], 'idx_alerts_user_service_read_created');
            }
        });

        // 3. Create materialized view for dashboard stats (PostgreSQL specific)
        DB::statement("
            CREATE MATERIALIZED VIEW IF NOT EXISTS dashboard_stats_mv AS
            SELECT 
                service_id,
                DATE(date_captured) as stat_date,
                COUNT(*) as total_captures,
                COUNT(CASE WHEN sentiment = 'positive' THEN 1 END) as positive_count,
                COUNT(CASE WHEN sentiment = 'negative' THEN 1 END) as negative_count,
                COUNT(CASE WHEN sentiment = 'neutral' THEN 1 END) as neutral_count,
                COUNT(DISTINCT source) as unique_sources,
                COUNT(DISTINCT monitorable_id) as unique_monitorables
            FROM captured_information
            WHERE date_captured >= CURRENT_DATE - INTERVAL '1 year'
            GROUP BY service_id, DATE(date_captured)
        ");

        // Create index on materialized view
        $createIndexIfNotExists('idx_dashboard_stats_mv_service_date', 'service_id, stat_date DESC', 'btree', 'dashboard_stats_mv');

        // 4. Create function to refresh materialized view
        DB::statement("
            CREATE OR REPLACE FUNCTION refresh_dashboard_stats()
            RETURNS void AS $$
            BEGIN
                REFRESH MATERIALIZED VIEW CONCURRENTLY dashboard_stats_mv;
            END;
            $$ LANGUAGE plpgsql;
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop materialized view and function
        DB::statement("DROP FUNCTION IF EXISTS refresh_dashboard_stats()");
        DB::statement("DROP MATERIALIZED VIEW IF EXISTS dashboard_stats_mv");

        // List of indexes to drop
        $indexesToDrop = [
            'idx_ci_service_date_captured_optimized',
            'idx_ci_service_sentiment_date_covering',
            'idx_ci_service_monitorable_date',
            'idx_ci_service_source_date_covering',
            'idx_ci_date_captured_desc',
            'idx_ci_processed_service_date',
        ];

        foreach ($indexesToDrop as $indexName) {
            $existingIndex = DB::select("
                SELECT 1 FROM pg_indexes
                WHERE tablename = 'captured_information' AND indexname = ?
            ", [$indexName]);

            if (!empty($existingIndex)) {
                DB::statement("DROP INDEX CONCURRENTLY IF EXISTS {$indexName}");
            }
        }

        // Drop table-specific indexes
        Schema::table('keywords', function (Blueprint $table) {
            if ($this->indexExists('keywords', 'idx_keywords_service_active_phrase')) {
                $table->dropIndex('idx_keywords_service_active_phrase');
            }
        });

        Schema::table('competitors', function (Blueprint $table) {
            if ($this->indexExists('competitors', 'idx_competitors_service_active_name')) {
                $table->dropIndex('idx_competitors_service_active_name');
            }
        });

        Schema::table('alerts', function (Blueprint $table) {
            if ($this->indexExists('alerts', 'idx_alerts_user_service_read_created')) {
                $table->dropIndex('idx_alerts_user_service_read_created');
            }
        });
    }

    /**
     * Check if an index exists on a table
     */
    private function indexExists(string $table, string $indexName): bool
    {
        $indexes = DB::select("
            SELECT indexname FROM pg_indexes 
            WHERE tablename = ? AND indexname = ?
        ", [$table, $indexName]);

        return !empty($indexes);
    }
};