<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_shares', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade'); // Who shared
            $table->uuid('captured_information_id');
            $table->foreign('captured_information_id')->references('id')->on('captured_information')->onDelete('cascade'); // What was shared
            $table->enum('channel', ['email', 'sms', 'whatsapp']); // How it was shared
            $table->string('recipient'); // Email, phone number, or handle
            $table->text('custom_message')->nullable(); // Additional message from user
            $table->json('share_data')->nullable(); // What specific data was included
            $table->boolean('delivery_confirmed')->default(false);
            $table->timestamp('delivered_at')->nullable();
            $table->text('delivery_error')->nullable();
            $table->uuid('service_id')->nullable();
            $table->foreign('service_id')->references('id')->on('services')->onDelete('set null');
            $table->timestamps();
            
            $table->index(['user_id', 'created_at']);
            $table->index(['channel', 'delivery_confirmed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_shares');
    }
};
