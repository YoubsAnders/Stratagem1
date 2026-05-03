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
        Schema::create('source_exclusions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 50)->unique(); // e.g., 'spam', 'adult', 'fake-news'
            $table->string('name', 100); // e.g., 'Spam Sites', 'Adult Content', 'Fake News'
            $table->string('type')->nullable();
            $table->string('pattern')->nullable();
            $table->text('description')->nullable();
            $table->text('reason')->nullable();
            $table->string('severity', 10)->default('medium'); // e.g., 'low', 'medium', 'high', 'critical'
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->uuid('service_id')->nullable();
            $table->foreign('service_id')->references('id')->on('services')->onDelete('set null');
            $table->timestamps();
            
            $table->index(['is_active', 'severity', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('source_exclusions');
    }
};
