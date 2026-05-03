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
        Schema::create('continuous_crawler_executions', function (Blueprint $table) {
            $table->id();
            $table->string('execution_id')->unique();
            $table->enum('status', ['running', 'completed', 'failed', 'cancelled'])->default('running');
            $table->json('targets'); // Keywords and competitors being processed
            $table->json('results')->nullable(); // Execution results
            $table->json('resource_usage')->nullable(); // Memory, CPU usage
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->integer('retry_count')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('continuous_crawler_executions');
    }
};