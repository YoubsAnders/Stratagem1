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
        Schema::create('users', function (Blueprint $table) {
            // UUID primary key, which maps directly to PostgreSQL's UUID type.
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->string("phone", 15)->nullable();
            $table->string("job_title")->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->uuid('service_id')->nullable();
            $table->foreign('service_id')->references('id')->on('services')->onDelete('set null');
            $table->uuid('created_by')->nullable();
            $table->boolean('enable_two_factor')->default(false);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('locale', 5)->default('en');

       
            $table->json('alert_channels')->nullable();
            $table->boolean('is_subscribed_to_alerts')->default(true);
            $table->string('password');
            $table->rememberToken(); 
            $table->timestamps();   
        });

        // Add the self-referencing foreign key in a separate Schema::table call.
        // This ensures the 'users' table is fully created and its 'id' primary key
        // is established before the foreign key constraint is applied.
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->uuid('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop foreign key first to avoid dependency issues during rollback
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
        });

        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
