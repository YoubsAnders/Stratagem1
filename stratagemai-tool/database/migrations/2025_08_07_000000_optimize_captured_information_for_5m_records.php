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
     * This migration adds ultra-high performance optimizations for 5M+ records
     */
    public function up(): void
    {
        // Helper function to safely create indexes
        $createIndexIfNotExists = function ($indexName, $columns, $type = 'btree', $tableName = 'captured_information', $options = null) {
            $existingIndex = DB::select("
                SELECT 1 FROM pg_indexes
                WHERE tablename = ? AND indexname = ?
            ", [$tableName, $indexName]);

            if (empty($existingIndex)) {
                $indexSql = "CREATE INDEX CONCURRENTLY {$indexName} ON {$tableName}";
                
                if ($type === 'gin') {
                    $indexSql .= " USING GIN ({$columns})";
                } elseif ($type === 'partial') {
                    $indexSql .= " ({$columns}) WHERE {$options}";
                } elseif ($type === 'hash') {
                    $indexSql .= " USING HASH ({$columns})";
                } else {
                    $indexSql .= " ({$columns})";
                }
                
                if ($options && $type !== 'partial') {
                    $indexSql .= " {$options}";
                }

                DB::statement($indexSql);
                echo "Created ultra-performance index: {$indexName}\n";
            } else {
                echo "Index already exists: {$indexName}\n";
            }
        };

        // 1. ULTRA-HIGH PERFORMANCE INDEXES FOR 5M+ RECORDS
        
        // Composite index for the most common dashboard query pattern
        $createIndexIfNotExists(
            'idx_ci_ultra_dashboard_query', 
            'service_id, date_captured DESC, sentiment, content_type, monitorable_type, monitorable_id'
        );

        // Optimized index for real-time stats calculations
        $createIndexIfNotExists(
            'idx_ci_ultra_stats_optimized', 
            'service_id, sentiment, date_captured DESC'
        );

        // Hash index for exact service lookups (faster than btree for equality)
        $createIndexIfNotExists(
            'idx_ci_service_hash', 
            'service_id',
            'hash'
        );

        // Partial index for recent data (most accessed)
        // Temporarily disabled due to PostgreSQL IMMUTABLE function requirement
        // $recentDate = date('Y-m-d', strtotime('-30 days'));
        // $createIndexIfNotExists(
        //     'idx_ci_recent_data_ultra', 
        //     'service_id, date_captured DESC, id',
        //     'partial',
        //     'captured_information',
        //     "date_captured >= '{$recentDate}'"
        // );

        // 2. ADVANCED SEARCH OPTIMIZATIONS
        
        // Trigram index for fuzzy text search on large datasets
        DB::statement("CREATE EXTENSION IF NOT EXISTS pg_trgm");
        
        $createIndexIfNotExists(
            'idx_ci_title_trigram', 
            'title gin_trgm_ops',
            'gin'
        );

        $createIndexIfNotExists(
            'idx_ci_summary_trigram', 
            'summary gin_trgm_ops',
            'gin'
        );

        $createIndexIfNotExists(
            'idx_ci_source_trigram', 
            'source gin_trgm_ops',
            'gin'
        );

        // 3. PAGINATION OPTIMIZATIONS FOR LARGE DATASETS
        
        // Cursor pagination index (better than OFFSET for large datasets)
        $createIndexIfNotExists(
            'idx_ci_cursor_pagination', 
            'date_captured DESC, id DESC'
        );

        // Service-specific cursor pagination
        $createIndexIfNotExists(
            'idx_ci_service_cursor_pagination', 
            'service_id, date_captured DESC, id DESC'
        );

        // 4. FILTERING OPTIMIZATIONS
        
        // Multi-column index for complex filtering
        $createIndexIfNotExists(
            'idx_ci_complex_filter', 
            'service_id, content_type, sentiment, date_captured DESC'
        );

        // Source filtering with service context
        $createIndexIfNotExists(
            'idx_ci_source_service_filter', 
            'service_id, source, date_captured DESC'
        );

        // 5. MATERIALIZED VIEW FOR ULTRA-FAST STATS
        
        // Drop existing materialized view if it exists
        DB::statement("DROP MATERIALIZED VIEW IF EXISTS captured_info_stats_mv");
        
        // Create materialized view for lightning-fast stats
        DB::statement("
            CREATE MATERIALIZED VIEW captured_info_stats_mv AS
            SELECT 
                service_id,
                COUNT(*) as total_count,
                COUNT(*) FILTER (WHERE sentiment = 'positive') as positive_count,
                COUNT(*) FILTER (WHERE sentiment = 'negative') as negative_count,
                COUNT(*) FILTER (WHERE sentiment = 'neutral') as neutral_count,
                COUNT(*) FILTER (WHERE date_captured >= CURRENT_DATE - INTERVAL '1 day') as recent_count,
                COUNT(*) FILTER (WHERE date_captured >= CURRENT_DATE - INTERVAL '7 days') as week_count,
                COUNT(*) FILTER (WHERE date_captured >= CURRENT_DATE - INTERVAL '30 days') as month_count,
                MAX(date_captured) as last_updated,
                COUNT(DISTINCT content_type) as content_types_count,
                COUNT(DISTINCT source) as sources_count
            FROM captured_information 
            GROUP BY service_id
        ");

        // Index the materialized view
        DB::statement("CREATE UNIQUE INDEX idx_stats_mv_service ON captured_info_stats_mv (service_id)");

        // 6. PARTITIONING PREPARATION (for future scaling beyond 10M records)
        
        // Add partitioning function for date-based partitioning
        DB::statement("
            CREATE OR REPLACE FUNCTION get_partition_name(date_val DATE)
            RETURNS TEXT AS $$
            BEGIN
                RETURN 'captured_information_' || TO_CHAR(date_val, 'YYYY_MM');
            END;
            $$ LANGUAGE plpgsql;
        ");

        // 7. QUERY OPTIMIZATION FUNCTIONS
        
        // Function for efficient stats calculation
        DB::statement("
            CREATE OR REPLACE FUNCTION get_service_stats(p_service_id UUID DEFAULT NULL)
            RETURNS TABLE(
                total_count BIGINT,
                positive_count BIGINT,
                negative_count BIGINT,
                neutral_count BIGINT,
                recent_count BIGINT
            ) AS $$
            BEGIN
                IF p_service_id IS NULL THEN
                    RETURN QUERY
                    SELECT 
                        SUM(s.total_count)::BIGINT,
                        SUM(s.positive_count)::BIGINT,
                        SUM(s.negative_count)::BIGINT,
                        SUM(s.neutral_count)::BIGINT,
                        SUM(s.recent_count)::BIGINT
                    FROM captured_info_stats_mv s;
                ELSE
                    RETURN QUERY
                    SELECT 
                        s.total_count,
                        s.positive_count,
                        s.negative_count,
                        s.neutral_count,
                        s.recent_count
                    FROM captured_info_stats_mv s
                    WHERE s.service_id = p_service_id;
                END IF;
            END;
            $$ LANGUAGE plpgsql;
        ");

        // 8. MAINTENANCE OPTIMIZATIONS
        
        // Auto-vacuum settings for high-volume table
        DB::statement("
            ALTER TABLE captured_information SET (
                autovacuum_vacuum_scale_factor = 0.1,
                autovacuum_analyze_scale_factor = 0.05,
                autovacuum_vacuum_cost_limit = 1000
            )
        ");

        // 9. REFRESH MATERIALIZED VIEW
        DB::statement("REFRESH MATERIALIZED VIEW captured_info_stats_mv");

        // 10. UPDATE TABLE STATISTICS
        DB::statement("ANALYZE captured_information");

        echo "Ultra-high performance optimization for 5M+ records completed successfully!\n";
        echo "Materialized view created for lightning-fast stats.\n";
        echo "Trigram indexes created for fuzzy search.\n";
        echo "Cursor pagination indexes created for better large dataset handling.\n";
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // List of all indexes created by this migration
        $indexesToDrop = [
            'idx_ci_ultra_dashboard_query',
            'idx_ci_ultra_stats_optimized',
            'idx_ci_service_hash',
            'idx_ci_recent_data_ultra',
            'idx_ci_title_trigram',
            'idx_ci_summary_trigram',
            'idx_ci_source_trigram',
            'idx_ci_cursor_pagination',
            'idx_ci_service_cursor_pagination',
            'idx_ci_complex_filter',
            'idx_ci_source_service_filter',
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

        // Drop materialized view
        DB::statement("DROP MATERIALIZED VIEW IF EXISTS captured_info_stats_mv");
        
        // Drop functions
        DB::statement("DROP FUNCTION IF EXISTS get_partition_name(DATE)");
        DB::statement("DROP FUNCTION IF EXISTS get_service_stats(UUID)");

        echo "Ultra-high performance optimization rollback completed!\n";
    }
};