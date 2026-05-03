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
        Schema::create('crawler_notifications', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['service_failure', 'execution_failure', 'resource_warning', 'configuration_change']);
            $table->string('title');
            $table->text('message');
            $table->json('metadata')->nullable(); // Additional data
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crawler_notifications');
    }
};