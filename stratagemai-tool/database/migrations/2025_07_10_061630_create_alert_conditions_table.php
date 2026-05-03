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
        Schema::create('alert_conditions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('condition_type', ['sentiment', 'entity', 'topic', 'keyword', 'combination', 'metadata']);
            $table->json('condition_parameters');
            $table->boolean('is_active')->default(true);
            $table->enum('severity', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->enum('threshold_type', ['occurrence', 'percentage', 'time_window', 'sentiment_score', 'count'])->nullable();
            $table->decimal('threshold_value', 10, 4)->nullable();
            $table->integer('time_window_minutes')->nullable()->comment('For time-based thresholds');
            $table->boolean('must_match_all')->default(false)->comment('For combination conditions');

            $table->text('custom_message_template')->nullable();
            $table->integer('cooldown_minutes')->default(0)->comment('Prevent duplicate alerts within this timeframe');
            $table->uuid('created_by')->nullable()->comment('User who created the condition');
            $table->uuid('service_id')->nullable();
            $table->foreign('service_id')->references('id')->on('services')->onDelete('set null');
            $table->timestamps();

            // Indexes
            $table->index('name');
            $table->index('severity');
            $table->index('is_active');
            $table->index('condition_type');
            $table->index('created_by');

            // Foreign key constraint
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alert_conditions');
    }
};
