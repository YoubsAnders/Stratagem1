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
        Schema::create('summarization_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->json('entities_involved')->nullable();
            $table->json('captured_information_ids')->nullable();
            $table->date('date_from');
            $table->date('date_to');
            $table->text('prompt');
            $table->enum('length', ['short', 'medium', 'long']);
            $table->enum('format', ['bullet_points', 'paragraph', 'executive_summary']);
            $table->longText('summary');
            $table->integer('word_count')->nullable();
            $table->decimal('processing_time', 8, 2)->nullable(); // in seconds
            $table->integer('tokens_used')->nullable();
            $table->decimal('cost_estimate', 10, 4)->nullable(); // in USD
            $table->uuid('service_id')->nullable();
            $table->foreign('service_id')->references('id')->on('services')->onDelete('set null');
            $table->timestamps();
            
            // Indexes
            $table->index(['user_id', 'created_at']);
            $table->index(['date_from', 'date_to']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('summarization_logs');
    }
};
