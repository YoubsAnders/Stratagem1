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
     * This migration optimizes the captured_information table indexes for better performance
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
                } else {
                    $indexSql .= " ({$columns})";
                }
                
                if ($options && $type !== 'partial') {
                    $indexSql .= " {$options}";
                }

                DB::statement($indexSql);
                echo "Created index: {$indexName}\n";
            } else {
                echo "Index already exists: {$indexName}\n";
            }
        };

        // Remove any redundant or poorly performing indexes first
        $indexesToDrop = [
            'idx_ci_service_sentiment_date', // Will be replaced with better composite
            'idx_ci_service_source_date',    // Will be replaced with better composite
            'idx_ci_service_content_type_date', // Will be replaced with better composite
        ];

        foreach ($indexesToDrop as $indexName) {
            $existingIndex = DB::select("
                SELECT 1 FROM pg_indexes
                WHERE tablename = 'captured_information' AND indexname = ?
            ", [$indexName]);

            if (!empty($existingIndex)) {
                DB::statement("DROP INDEX CONCURRENTLY IF EXISTS {$indexName}");
                echo "Dropped redundant index: {$indexName}\n";
            }
        }

        // 1. PRIMARY ACCESS PATTERNS - Most critical indexes
        // Core service + date filtering (used in virtually all dashboard queries)
        $createIndexIfNotExists(
            'idx_ci_service_date_captured_optimized', 
            'service_id, date_captured DESC'
        );

        // 2. POLYMORPHIC RELATIONSHIP OPTIMIZATION
        // Enhanced polymorphic index for keyword/competitor lookups
        $createIndexIfNotExists(
            'idx_ci_monitorable_service_date', 
            'monitorable_type, monitorable_id, service_id, date_captured DESC'
        );

        // 3. DASHBOARD WIDGET SPECIFIC INDEXES
        // Sentiment analysis queries (SentimentChart widget)
        $createIndexIfNotExists(
            'idx_ci_sentiment_service_date_filtered', 
            'sentiment, service_id, date_captured DESC',
            'partial',
            'captured_information',
            'sentiment IS NOT NULL'
        );

        // Source distribution queries (SourcesChart widget)
        $createIndexIfNotExists(
            'idx_ci_source_service_date_optimized', 
            'source, service_id, date_captured DESC'
        );

        // Content type filtering
        $createIndexIfNotExists(
            'idx_ci_content_type_service_date', 
            'content_type, service_id, date_captured DESC'
        );

        // 4. SEARCH AND CONTENT ANALYSIS INDEXES
        // Enhanced JSONB indexes for key_entities (WordBubble widget)
        $createIndexIfNotExists(
            'idx_ci_key_entities_optimized', 
            'key_entities jsonb_path_ops',
            'gin'
        );

        // Geographic focus for geographic analysis
        $createIndexIfNotExists(
            'idx_ci_geographic_focus_gin', 
            'geographic_focus jsonb_path_ops',
            'gin'
        );

        // Topic tags for content analysis
        $createIndexIfNotExists(
            'idx_ci_topic_tags_gin', 
            'topic_tags jsonb_path_ops',
            'gin'
        );

        // 5. CONTENT HASH INDEX for duplicate detection
        // Improve the content_hash index for better performance
        $createIndexIfNotExists(
            'idx_ci_content_hash_service', 
            'content_hash, service_id',
            'btree',
            'captured_information',
            'WHERE content_hash IS NOT NULL'
        );

        // 6. PROCESSING AND BACKGROUND JOB INDEXES
        // Unprocessed records index for background jobs
        $createIndexIfNotExists(
            'idx_ci_unprocessed_date', 
            'date_captured DESC',
            'partial',
            'captured_information',
            'is_processed = false'
        );

        // Recent captures for dashboard latest items
        $createIndexIfNotExists(
            'idx_ci_recent_captures', 
            'service_id, date_captured DESC, id'
        );

        // 7. LANGUAGE AND INTERNATIONALIZATION
        // Language-based filtering index
        $createIndexIfNotExists(
            'idx_ci_language_service_date', 
            'language, service_id, date_captured DESC'
        );

        // 8. ADVANCED ANALYTICS INDEXES
        // Sentiment score analysis (for detailed sentiment analytics)
        $createIndexIfNotExists(
            'idx_ci_sentiment_score_filtered', 
            'sentiment_score DESC, service_id, date_captured DESC',
            'partial',
            'captured_information',
            'sentiment_score IS NOT NULL'
        );

        // 9. COVERING INDEXES for common queries
        // Dashboard summary covering index
        $createIndexIfNotExists(
            'idx_ci_dashboard_summary_covering', 
            'service_id, date_captured DESC, sentiment, source, content_type, monitorable_type, monitorable_id'
        );

        // 10. OPTIMIZE EXISTING SEARCH VECTOR
        // Ensure search vector is properly indexed and optimized
        $existingSearchIndex = DB::select("
            SELECT 1 FROM pg_indexes
            WHERE tablename = 'captured_information' AND indexname = 'captured_info_search_idx'
        ");

        if (empty($existingSearchIndex)) {
            DB::statement("CREATE INDEX CONCURRENTLY captured_info_search_idx ON captured_information USING GIN (search_vector)");
            echo "Created search vector index\n";
        }

        // 11. CREATE STATISTICS for better query planning
        // PostgreSQL extended statistics for correlated columns
        DB::statement("
            CREATE STATISTICS IF NOT EXISTS captured_info_service_date_stats 
            ON service_id, date_captured 
            FROM captured_information
        ");

        DB::statement("
            CREATE STATISTICS IF NOT EXISTS captured_info_monitorable_stats 
            ON monitorable_type, monitorable_id, service_id 
            FROM captured_information
        ");

        // Analyze the table to update statistics
        DB::statement("ANALYZE captured_information");

        echo "Index optimization completed successfully!\n";
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // List of all indexes created by this migration
        $indexesToDrop = [
            'idx_ci_service_date_captured_optimized',
            'idx_ci_monitorable_service_date',
            'idx_ci_sentiment_service_date_filtered',
            'idx_ci_source_service_date_optimized',
            'idx_ci_content_type_service_date',
            'idx_ci_key_entities_optimized',
            'idx_ci_geographic_focus_gin',
            'idx_ci_topic_tags_gin',
            'idx_ci_content_hash_service',
            'idx_ci_unprocessed_date',
            'idx_ci_recent_captures',
            'idx_ci_language_service_date',
            'idx_ci_sentiment_score_filtered',
            'idx_ci_dashboard_summary_covering',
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

        // Drop statistics
        DB::statement("DROP STATISTICS IF EXISTS captured_info_service_date_stats");
        DB::statement("DROP STATISTICS IF EXISTS captured_info_monitorable_stats");

        echo "Index optimization rollback completed!\n";
    }
};
