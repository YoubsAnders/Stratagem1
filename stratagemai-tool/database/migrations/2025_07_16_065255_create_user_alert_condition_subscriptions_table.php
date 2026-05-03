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
        // This pivot table links users to the specific alert conditions they want to receive notifications for.
        Schema::create('user_alert_condition_subscriptions', function (Blueprint $table) {
            $table->uuid('user_id');
            $table->foreign('user_id')
                ->references('id')
                ->on('users') // Assumes your users table is named 'users'
                ->onDelete('cascade');

            $table->uuid('alert_condition_id');
            $table->foreign('alert_condition_id')
                ->references('id')
                ->on('alert_conditions') // Assumes your alert_conditions table
                ->onDelete('cascade');

            // Defines a composite primary key to ensure unique subscriptions
            $table->primary(['user_id', 'alert_condition_id']);

            $table->timestamps(); // For tracking when the subscription was created/updated
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_alert_condition_subscriptions');
    }
};
