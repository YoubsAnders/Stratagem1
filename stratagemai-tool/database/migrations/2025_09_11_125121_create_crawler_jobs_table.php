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
        Schema::create('crawler_jobs', function (Blueprint $table) {
            $table->string('job_id')->primary();
            $table->enum('status', ['pending', 'running', 'completed', 'failed', 'cancelled', 'stopped'])->default('pending');
            $table->json('keywords')->nullable();
            $table->json('competitors')->nullable();
            $table->json('progress')->nullable();
            $table->timestamps();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->integer('retry_count')->default(0);
            $table->json('metadata')->nullable();
            
            // Indexes for performance
            $table->index('status');
            $table->index('created_at');
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crawler_jobs');
    }
};