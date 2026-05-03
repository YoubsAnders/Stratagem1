<?php
// filepath: /Users/mbutuhescarter/Code/projects/StratagemAI/stratagemai-tool/database/migrations/2025_07_30_000001_add_dashboard_performance_indexes.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Critical indexes for dashboard performance
        Schema::table('captured_information', function (Blueprint $table) {
            $table->index(['service_id', 'date_captured'], 'idx_captured_info_service_date');
            $table->index(['date_captured'], 'idx_captured_info_date');
            $table->index(['monitorable_id', 'monitorable_type'], 'idx_captured_info_monitorable');
        });

        Schema::table('alerts', function (Blueprint $table) {
            $table->index(['user_id', 'service_id', 'is_read'], 'idx_alerts_user_service_read');
            $table->index(['created_at'], 'idx_alerts_created_at');
        });

        Schema::table('keywords', function (Blueprint $table) {
            $table->index(['service_id', 'is_active'], 'idx_keywords_service_active');
            $table->index(['category_id', 'service_id'], 'idx_keywords_category_service');
        });

        Schema::table('competitors', function (Blueprint $table) {
            $table->index(['service_id', 'is_active'], 'idx_competitors_service_active');
            $table->index(['category_id', 'service_id'], 'idx_competitors_category_service');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->index(['service_id'], 'idx_categories_service');
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->index(['user_id', 'service_id', 'created_at'], 'idx_reports_user_service_created');
        });

        Schema::table('data_shares', function (Blueprint $table) {
            $table->index(['user_id', 'service_id', 'created_at'], 'idx_data_shares_user_service_created');
        });

        Schema::table('alert_conditions', function (Blueprint $table) {
            $table->index(['service_id', 'is_active'], 'idx_alert_conditions_service_active');
            $table->index(['severity'], 'idx_alert_conditions_severity');
        });
    }

    public function down(): void
    {
        Schema::table('captured_information', function (Blueprint $table) {
            $table->dropIndex('idx_captured_info_service_date');
            $table->dropIndex('idx_captured_info_date');
            $table->dropIndex('idx_captured_info_monitorable');
        });

        Schema::table('alerts', function (Blueprint $table) {
            $table->dropIndex('idx_alerts_user_service_read');
            $table->dropIndex('idx_alerts_created_at');
        });

        Schema::table('keywords', function (Blueprint $table) {
            $table->dropIndex('idx_keywords_service_active');
            $table->dropIndex('idx_keywords_category_service');
        });

        Schema::table('competitors', function (Blueprint $table) {
            $table->dropIndex('idx_competitors_service_active');
            $table->dropIndex('idx_competitors_category_service');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('idx_categories_service');
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex('idx_reports_user_service_created');
        });

        Schema::table('data_shares', function (Blueprint $table) {
            $table->dropIndex('idx_data_shares_user_service_created');
        });

        Schema::table('alert_conditions', function (Blueprint $table) {
            $table->dropIndex('idx_alert_conditions_service_active');
            $table->dropIndex('idx_alert_conditions_severity');
        });
    }
};
