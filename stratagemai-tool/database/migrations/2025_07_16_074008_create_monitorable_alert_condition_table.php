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
        // This pivot table will link AlertConditions to multiple Keywords or Competitors
        Schema::create('monitorable_alert_condition', function (Blueprint $table) {
            $table->uuid('alert_condition_id');
            $table->foreign('alert_condition_id')
                ->references('id')
                ->on('alert_conditions')
                ->onDelete('cascade');

            // Using individual columns and then indexing with a custom, shorter name
            $table->uuid('monitorable_id');
            $table->string('monitorable_type');
            // Add a specific index with a shorter name
            $table->index(['monitorable_type', 'monitorable_id'], 'mon_alert_cond_idx');

            $table->primary(['alert_condition_id', 'monitorable_id', 'monitorable_type'], 'alert_monitorable_primary');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monitorable_alert_condition');
    }
};
