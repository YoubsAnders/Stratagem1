<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competitors', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('website')->nullable();
            $table->uuid('category_id');
            $table->foreign('category_id')->references('id')->on('categories')->onDelete('cascade');
            $table->enum('relationship_type', ['competitor', 'partner'])->default('competitor');
            $table->enum('fetch_frequency', ['hourly', 'daily', 'weekly', 'monthly', 'custom'])->default('daily');
            $table->integer('custom_frequency_hours')->nullable();
            $table->integer('data_retention_months')->default(9);
            $table->json('social_media_handles')->nullable(); // {platform: handle}
            $table->json('key_products_services')->nullable(); // Array of products/services
            $table->string('industry')->nullable();
            $table->boolean('track_financial_info')->default(false);
            $table->json('key_personnel')->nullable(); // Array of key people to monitor
            $table->boolean('send_alerts')->default(false);
            $table->json('alert_conditions')->nullable();
            $table->json('alert_channels')->nullable();
            $table->boolean('is_active')->default(true);
            $table->uuid('created_by');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->timestamp('last_crawled_at')->nullable();
            $table->enum('crawl_status', ['pending', 'in_progress', 'completed', 'failed', 'disabled'])->default('pending');
            $table->timestamp('next_crawl_at')->nullable();
            $table->integer('consecutive_failures')->default(0);
            $table->json('crawl_config')->nullable(); // Store custom config per competitor
            $table->enum('priority', ['low', 'normal', 'high', 'critical'])->default('normal');
            $table->uuid('service_id')->nullable();
            $table->foreign('service_id')->references('id')->on('services')->onDelete('set null');
            $table->timestamps();
            
            $table->index(['is_active', 'fetch_frequency']);
            $table->index('last_crawled_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competitors');
    }
};
