<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keywords', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('phrase');
            $table->uuid('category_id');
            $table->foreign('category_id')->references('id')->on('categories')->onDelete('cascade');
            $table->enum('fetch_frequency', ['hourly', 'daily', 'weekly', 'custom'])->default('daily');
            $table->integer('custom_frequency_hours')->nullable(); // For custom frequency
            $table->integer('data_retention_months')->default(9);
            $table->json('geographic_focus')->nullable(); // Array of countries/regions
            $table->json('languages')->nullable(); // Array of language codes
            $table->json('source_preferences')->nullable(); // Preferred sources
            $table->json('source_exclusions')->nullable(); // Excluded sources
            $table->boolean('send_alerts')->default(false);
            $table->json('alert_conditions')->nullable(); // Alert trigger conditions
            $table->json('alert_channels')->nullable(); // email, sms, slack, etc.
            $table->boolean('is_active')->default(true);
            $table->uuid('created_by');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->timestamp('last_crawled_at')->nullable();
            $table->enum('crawl_status', ['pending', 'in_progress', 'completed', 'failed', 'disabled'])->default('pending');
            $table->timestamp('next_crawl_at')->nullable();
            $table->integer('consecutive_failures')->default(0);
            $table->json('crawl_config')->nullable(); // Store custom config per keyword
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
        Schema::dropIfExists('keywords');
    }
};
