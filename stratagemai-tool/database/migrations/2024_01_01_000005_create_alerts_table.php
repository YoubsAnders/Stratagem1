<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alerts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->uuid('captured_information_id');
            $table->foreign('captured_information_id')->references('id')->on('captured_information')->onDelete('cascade');
            $table->uuid('keyword_id')->nullable();
            $table->foreign('keyword_id')->references('id')->on('keywords')->onDelete('cascade');
            $table->uuid('competitor_id')->nullable();
            $table->foreign('competitor_id')->references('id')->on('competitors')->onDelete('cascade');
            $table->string('alert_type'); // sentiment_change, new_mention, keyword_spike, etc.
            $table->string('title');
            $table->text('message');
            $table->json('alert_data')->nullable(); // Additional alert context
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->json('channels_sent')->nullable(); // Track which channels were notified
            $table->uuid('service_id')->nullable();
            $table->foreign('service_id')->references('id')->on('services')->onDelete('set null');
            $table->timestamps();
            
            $table->index(['user_id', 'is_read', 'created_at']);
            $table->index(['alert_type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};
