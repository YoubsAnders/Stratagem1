<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{

    /**
     * Indicates if the migration should be run within a transaction.
     *
     * @var bool
     */
    public $withinTransaction = false;


    /**
     * Run the migrations.
     */
    public function up(): void
    {
        
        if (!Schema::hasTable('captured_information')) {
            Schema::create('captured_information', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('title')->nullable();
                $table->text('summary');
                $table->string('source');
                $table->text('link_to_source');
                $table->timestamp('date_published')->nullable();
                $table->timestamp('date_captured');

                // Polymorphic relationship (monitorable_type, monitorable_id)
                // uuidMorphs should create the columns and basic indexes
                $table->uuidMorphs('monitorable');

                // Analysis fields
                $table->enum('sentiment', ['positive', 'negative', 'neutral'])->nullable();
                $table->decimal('sentiment_score', 5, 4)->nullable();
                $table->jsonb('key_entities')->nullable();
                $table->jsonb('topic_tags')->nullable();
                $table->jsonb('geographic_focus')->nullable();
                $table->string('source_location')->nullable();
                $table->string('language', 5)->default('en');
                // Content hash for duplicates
                $table->string('content_hash', 128)->nullable()->unique(); // Unique constraint creates an index
                $table->enum('content_type', [
                    'news_article',
                    'blog_post',
                    'social_media',
                    'press_release',
                    'forum_post',
                    'website_page',
                    'video',
                    'podcast',
                    'other'
                ])->default('other');

                // Content storage
                $table->string('original_content_s3_url')->nullable();
                $table->text('original_content_excerpt')->nullable();
                $table->longText('full_content')->nullable();
                // Metadata
                $table->jsonb('crawl_metadata')->nullable();
                $table->boolean('is_processed')->default(false);

                // Service relationship
                $table->uuid('service_id')->nullable();
                $table->foreign('service_id')->references('id')->on('services')->onDelete('set null');

                $table->timestamps();
                $table->index('service_id'); // Index for service_id foreign key lookups

            });
        } // End table creation check

        // --- CRITICAL & RECOMMENDED INDEXES for Dashboard Performance ---
        // These are essential for the queries in the refactored dashboard components
        // and align with indexes mentioned in comments or implied by direct queries.

        // Helper function to create indexes safely (checks if they exist)
        // This is useful when $withinTransaction = false and you might re-run the migration
        $createIndexIfNotExists = function ($indexName, $columns, $type = 'btree', $tableName = 'captured_information') {
            // Check if index exists (PostgreSQL specific query)
            // Using DB::select instead of hasTable/hasColumn as there's no direct hasIndex
            $existingIndex = DB::select("
                SELECT 1 FROM pg_indexes
                WHERE tablename = ? AND indexname = ?
            ", [$tableName, $indexName]);

            if (empty($existingIndex)) {
                if ($type === 'btree') {
                    // Default btree index
                    DB::statement("CREATE INDEX CONCURRENTLY {$indexName} ON {$tableName} ({$columns})");
                } elseif ($type === 'gin') {
                    // GIN index
                    DB::statement("CREATE INDEX CONCURRENTLY {$indexName} ON {$tableName} USING GIN ({$columns})");
                }
                // Add other types (gist, etc.) if needed
            }
        };

        // 1. Core filter indexes (Fundamental for almost all components)
        // Efficient filtering by service and date range.
        $createIndexIfNotExists('idx_ci_service_date_captured', 'service_id, date_captured');

        // 2. Polymorphic relationship indexes (Essential for KeywordsChart, CompetitorsChart, RecentCaptures)
        // uuidMorphs should create (monitorable_type, monitorable_id). Ensure it's optimized.
        // Adding a composite index including service_id can be very beneficial.
        $createIndexIfNotExists('idx_ci_service_monitorable', 'service_id, monitorable_type, monitorable_id');

        // 3. Sentiment index (Crucial for SentimentChart)
        // For filtering/grouping by sentiment efficiently.
        $createIndexIfNotExists('idx_ci_sentiment', 'sentiment');
        // Composite index for service, sentiment, date (highly efficient for SentimentChart query).
        $createIndexIfNotExists('idx_ci_service_sentiment_date', 'service_id, sentiment, date_captured');

        // 4. Source index (Crucial for SourcesChart)
        // For grouping by source efficiently.
        $createIndexIfNotExists('idx_ci_source', 'source');
        // Composite index for service, source, date (highly efficient for SourcesChart query).
        $createIndexIfNotExists('idx_ci_service_source_date', 'service_id, source, date_captured');

        // 4.1. Source Location index (For geographic analysis and filtering)
        // For grouping by source location efficiently.
        $createIndexIfNotExists('idx_ci_source_location', 'source_location');
        // Composite index for service, source_location, date (efficient for geographic queries).
        $createIndexIfNotExists('idx_ci_service_source_location_date', 'service_id, source_location, date_captured');

        // 5. Content Type index (Useful for filters/stats)
        $createIndexIfNotExists('idx_ci_content_type', 'content_type');
        // Composite index for service, content_type, date.
        $createIndexIfNotExists('idx_ci_service_content_type_date', 'service_id, content_type, date_captured');

        // 6. Processed flag index (Potentially used by background jobs)
        $createIndexIfNotExists('idx_ci_processed_date', 'is_processed, date_captured');

        // 7. JSONB indexes (Crucial for WordBubble, potentially GeographicMap)
        // GIN index for key_entities for efficient JSONB operations (e.g., jsonb_array_elements_text).
        $createIndexIfNotExists('idx_ci_key_entities_gin', 'key_entities jsonb_path_ops', 'gin');
        // Uncomment the next lines if GeographicMap queries benefit significantly from a GIN index on geographic_focus
        // $createIndexIfNotExists('idx_ci_geographic_focus_gin', 'geographic_focus jsonb_path_ops', 'gin');

        // Add search_vector column if it doesn't exist
        if (!Schema::hasColumn('captured_information', 'search_vector')) {
            DB::statement("ALTER TABLE captured_information ADD COLUMN search_vector tsvector");
        }

        // Populate initial search vectors (might be slow on large tables)
        // Only update rows where search_vector is NULL to avoid re-processing everything on re-run
        DB::statement("
            UPDATE captured_information
            SET search_vector = to_tsvector('english',
                coalesce(title, '') || ' ' || coalesce(summary, '') || ' ' || coalesce(original_content_excerpt, '')
            )
            WHERE search_vector IS NULL
        ");

        // Create GIN index for search vector if it doesn't exist
        $indexes = DB::select("SELECT indexname FROM pg_indexes WHERE tablename = 'captured_information' AND indexname = 'captured_info_search_idx'");
        if (empty($indexes)) {
            DB::statement("CREATE INDEX CONCURRENTLY captured_info_search_idx ON captured_information USING GIN (search_vector)");
        }

        // Create or replace the trigger function
        DB::statement("
            CREATE OR REPLACE FUNCTION update_search_vector() RETURNS trigger AS $$
            BEGIN
                NEW.search_vector := to_tsvector('english',
                    coalesce(NEW.title, '') || ' ' || coalesce(NEW.summary, '') || ' ' || coalesce(NEW.original_content_excerpt, '')
                );
                RETURN NEW;
            END
            $$ LANGUAGE plpgsql;
        ");

        // Create the trigger if it doesn't exist
        // Check for trigger existence (PostgreSQL specific)
        $triggers = DB::select("SELECT tgname FROM pg_trigger WHERE tgname = 'tsvectorupdate_ci' AND tgrelid = 'captured_information'::regclass");
        if (empty($triggers)) {
            DB::statement("
                CREATE TRIGGER tsvectorupdate_ci BEFORE INSERT OR UPDATE
                ON captured_information FOR EACH ROW EXECUTE FUNCTION update_search_vector();
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop potentially added full-text search components
        // Check if trigger exists before dropping
        $triggers = DB::select("SELECT tgname FROM pg_trigger WHERE tgname = 'tsvectorupdate_ci' AND tgrelid = 'captured_information'::regclass");
        if (!empty($triggers)) {
            DB::statement("DROP TRIGGER IF EXISTS tsvectorupdate_ci ON captured_information");
        }
        // Note: Dropping functions concurrently is not standard in PostgreSQL.
        // Check if the function is used elsewhere before dropping.
        // It's safer to drop it only if we are sure it was created by this migration logic.
        // Let's check if the function body matches our creation.
        // A simpler approach for down migration is to attempt the drop.
        DB::statement("DROP FUNCTION IF EXISTS update_search_vector");

        // List of indexes to drop
        $indexesToDrop = [
            'idx_ci_service_date_captured',
            'idx_ci_service_monitorable', // Covers/Replaces idx_monitorable_service comment
            'idx_ci_sentiment',
            'idx_ci_service_sentiment_date',
            'idx_ci_source',
            'idx_ci_service_source_date',
            'idx_ci_source_location',
            'idx_ci_service_source_location_date',
            'idx_ci_content_type',
            'idx_ci_service_content_type_date', // Covers/Replaces idx_service_type_date comment
            'idx_ci_processed_date',
            'idx_ci_key_entities_gin',
            // 'idx_ci_geographic_focus_gin', // Uncomment if you added it
            'captured_info_search_idx', // Drop full-text search index
        ];

        foreach ($indexesToDrop as $indexName) {
            // Check if index exists before attempting to drop (safer for down migration)
            $existingIndex = DB::select("
                SELECT 1 FROM pg_indexes
                WHERE tablename = 'captured_information' AND indexname = ?
             ", [$indexName]);

            if (!empty($existingIndex)) {
                // PostgreSQL syntax to drop index concurrently
                DB::statement("DROP INDEX CONCURRENTLY IF EXISTS {$indexName}");
            }
        }

        // Drop foreign key constraint
        // Check if the foreign key constraint exists before dropping.
        // This is complex with raw SQL. It's often safer to rely on the table drop or
        // ensure the constraint name is known and standard.
        // Laravel usually names foreign key constraints like `table_column_foreign`.
        // Let's try to drop it by a likely name. If it fails, the table drop will clean it.
        // A more robust way involves querying the information schema.
        // For simplicity here, we assume the standard naming or that dropping the table handles it.
        // Schema::table('captured_information', function (Blueprint $table) {
        //     // This might fail if the constraint name is different or already dropped.
        //     // $table->dropForeign(['service_id']); // This requires the full constraint name which can vary.
        // });

        // Drop the table itself (ensure foreign keys are dropped first or rely on cascade)
        // Check if table exists before dropping
        if (Schema::hasTable('captured_information')) {
            Schema::dropIfExists('captured_information');
        }
    }
};
