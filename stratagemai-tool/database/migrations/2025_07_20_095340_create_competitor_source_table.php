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
        Schema::create('competitor_source', function (Blueprint $table) {
            $table->uuid('competitor_id');
            $table->foreign('competitor_id')
                ->references('id')
                ->on('competitors') 
                ->onDelete('cascade');

            $table->uuid('source_id');
            $table->foreign('source_id')
                ->references('id')
                ->on('sources')
                ->onDelete('cascade');

            // Defines a composite primary key to ensure unique subscriptions
            $table->primary(['competitor_id', 'source_id']);
            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('competitor_source');
    }
};
