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
        Schema::create('sources', function (Blueprint $table) {
            $table->uuid('id')->primary();  //
            $table->string('name');
            $table->enum('type', [
                'web_scrape',           // Web scraping for general websites
                'news_api',             // News API services
                'rss_feed',             // RSS feed monitoring
                'social_media_api',     // Social media platform APIs
                'api_integration',      // General API integrations
                'document_monitor',     // Document and file monitoring
            ])->default('web_scrape');
            $table->text('base_url')->nullable();
            $table->string('endpoint_path')->nullable();
            $table->string('api_key')->nullable();
            $table->json('auth_header')->nullable();
            $table->integer('max_results_per_source')->default(50);
            $table->boolean('enable_javascript_rendering')->default(false);
            $table->json('target_elements_css_selectors')->nullable();
            $table->json('user_agent_pool')->nullable();
            $table->json('proxy_config')->nullable();
            $table->integer('crawl_depth_links')->default(1);
            $table->json('include_url_patterns')->nullable();
            $table->json('exclude_url_patterns')->nullable();
            $table->integer('rate_limit_ms')->nullable();
            $table->integer('timeout_seconds')->default(30);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_reachable')->default(true);
            $table->timestamp('last_reachability_check')->nullable();
            $table->text('reachability_error')->nullable();
            $table->uuid('service_id')->nullable();
            $table->foreign('service_id')->references('id')->on('services')->onDelete('set null');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sources');
    }
};
