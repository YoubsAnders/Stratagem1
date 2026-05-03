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
        Schema::create('nlp_constants', function (Blueprint $table) {
            $table->id();
            $table->string('category')->index(); // e.g., 'maritime_terms', 'french_translations'
            $table->string('language')->default('en'); // e.g., 'en', 'fr'
            $table->string('key')->nullable(); // e.g., 'port', 'flux' for translations
            $table->json('value'); // The actual data (terms array, translations, etc.)
            $table->text('description')->nullable(); // Human readable description
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            // Indexes for efficient querying
            $table->index(['category', 'language']);
            $table->index(['category', 'language', 'key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nlp_constants');
    }
};

