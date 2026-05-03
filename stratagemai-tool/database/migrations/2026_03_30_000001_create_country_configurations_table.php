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
        Schema::create('country_configurations', function (Blueprint $table) {
            $table->id();
            $table->string('country_code', 3)->unique(); // CM, CF, TD
            $table->string('country_name');
            $table->boolean('is_active')->default(false);
            $table->json('settings')->nullable(); // flag, currency, language, etc.
            $table->uuid('created_by')->nullable();
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->timestamps();

            $table->index(['country_code', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('country_configurations');
    }
};