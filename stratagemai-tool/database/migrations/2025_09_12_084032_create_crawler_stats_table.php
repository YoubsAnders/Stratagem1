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
        Schema::create('crawler_stats', function (Blueprint $table) {
            $table->id();
            $table->string('stat_type'); // 'realtime', 'daily', 'weekly', 'monthly'
            $table->date('stat_date')->nullable(); // For daily/weekly/monthly stats
            $table->timestamp('stat_timestamp'); // When this stat was captured
            
            // === KEYWORDS & COMPETITORS STATS ===
            $table->integer('total_keywords')->default(0);
            $table->integer('active_keywords')->default(0);
            $table->integer('inactive_keywords')->default(0);
            $table->integer('keywords_due_for_crawling')->default(0);
            $table->integer('keywords_pending')->default(0);
            $table->integer('keywords_in_progress')->default(0);
            $table->integer('keywords_completed')->default(0);
            $table->integer('keywords_failed')->default(0);
            
            $table->integer('total_competitors')->default(0);
            $table->integer('active_competitors')->default(0);
            $table->integer('inactive_competitors')->default(0);
            $table->integer('competitors_due_for_crawling')->default(0);
            $table->integer('competitors_pending')->default(0);
            $table->integer('competitors_in_progress')->default(0);
            $table->integer('competitors_completed')->default(0);
            $table->integer('competitors_failed')->default(0);
            
            // === CAPTURED DATA STATS ===
            $table->integer('captured_today')->default(0);
            $table->integer('captured_yesterday')->default(0);
            $table->integer('captured_this_week')->default(0);
            $table->integer('captured_last_week')->default(0);
            $table->integer('captured_this_month')->default(0);
            $table->integer('captured_last_month')->default(0);
            $table->integer('captured_total')->default(0);
            
            // === CRAWLER PERFORMANCE STATS ===
            $table->integer('total_web_crawls')->default(0);
            $table->integer('successful_web_crawls')->default(0);
            $table->integer('failed_web_crawls')->default(0);
            $table->decimal('web_crawl_success_rate', 5, 2)->default(0); // percentage
            
            $table->integer('total_rss_items')->default(0);
            $table->integer('total_rss_matches')->default(0);
            $table->decimal('rss_match_rate', 5, 2)->default(0); // percentage
            
            $table->integer('total_continuous_crawls')->default(0);
            $table->integer('successful_continuous_crawls')->default(0);
            $table->integer('failed_continuous_crawls')->default(0);
            $table->decimal('continuous_crawl_success_rate', 5, 2)->default(0);
            
            // === CRAWLER USAGE BREAKDOWN ===
            $table->integer('web_crawler_usage')->default(0);
            $table->integer('playwright_crawler_usage')->default(0);
            $table->integer('fallback_crawler_usage')->default(0);
            $table->integer('rss_crawler_usage')->default(0);
            
            // === RSS FEEDS STATS ===
            $table->integer('rss_feeds_active')->default(0);
            $table->integer('rss_feeds_unstable')->default(0);
            $table->integer('rss_feeds_inactive')->default(0);
            $table->integer('rss_feeds_total')->default(0);
            
            // === SYSTEM PERFORMANCE ===
            $table->decimal('avg_crawl_duration', 8, 2)->default(0); // seconds
            $table->decimal('avg_response_time', 8, 2)->default(0); // milliseconds
            $table->integer('concurrent_crawls')->default(0);
            $table->integer('queue_size')->default(0);
            
            // === ERROR & FAILURE STATS ===
            $table->integer('timeout_errors')->default(0);
            $table->integer('connection_errors')->default(0);
            $table->integer('parsing_errors')->default(0);
            $table->integer('rate_limit_hits')->default(0);
            $table->integer('total_errors')->default(0);
            
            // === RECENT ACTIVITY (JSON) ===
            $table->json('recent_crawls')->nullable(); // Last 10 crawls with details
            $table->json('recent_errors')->nullable(); // Last 10 errors with details
            $table->json('top_performing_keywords')->nullable(); // Top 5 keywords by success rate
            $table->json('top_performing_competitors')->nullable(); // Top 5 competitors by success rate
            
            // === METADATA ===
            $table->json('crawler_config')->nullable(); // Current crawler configuration
            $table->json('system_info')->nullable(); // System resource usage, etc.
            $table->timestamp('last_updated');
            $table->timestamps();
            
            // Indexes for efficient querying
            $table->index(['stat_type', 'stat_date']);
            $table->index('stat_timestamp');
            $table->index('last_updated');
            $table->index(['stat_type', 'stat_timestamp']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crawler_stats');
    }
};