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
        Schema::create('content_hashes', function (Blueprint $table) {
            $table->id();
            $table->string('content_hash', length: 128)->unique(); // SHA-256 hash of content+title
            $table->string('url_hash', 128);
            $table->uuid('captured_information_id')->nullable()->after('id');

            $table->timestamps();
            // Optimized indexes for fast lookups
            $table->index(['content_hash'], 'idx_content_hash');     // Primary lookup
            $table->index(['url_hash'], 'idx_url_hash');             // Secondary lookup
            $table->index(['created_at'], 'idx_created_at');         // For cleanup operations
            $table->index(['updated_at'], 'idx_updated_at');         // For cleanup operations
            $table->index(['captured_information_id'], 'idx_captured_info_id');          // SHA-256 hash of URL for faster lookups
        });

        // Add foreign key constraint with cascade delete
        Schema::table('content_hashes', function (Blueprint $table) {
            $table->foreign('captured_information_id')
                ->references('id')
                ->on('captured_information')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('content_hashes');
    }
};
