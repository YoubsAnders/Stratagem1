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
        Schema::create('historical_aggregates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('monitorable_id');
            $table->enum('monitorable_type', ['keyword', 'competitor']);
            $table->enum('period_type', ['hourly', 'daily', 'weekly', 'monthly']);
            $table->timestamp('period_start');
            $table->timestamp('period_end');
            $table->string('metric_type', 50);
            $table->decimal('metric_value', 15, 4);
            $table->unsignedInteger('data_points')->default(0);
            $table->json('additional_metrics')->nullable();

            $table->unique([
                'monitorable_id',
                'monitorable_type',
                'period_type',
                'period_start',
                'metric_type'
            ], 'aggregate_unique_index');
            $table->uuid('service_id')->nullable();
            $table->foreign('service_id')->references('id')->on('services')->onDelete('set null');

            $table->index(['period_start', 'period_end'], 'period_range_index');
            $table->index(['monitorable_id', 'monitorable_type'], 'monitorable_index');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historical_aggregates');
    }
};
