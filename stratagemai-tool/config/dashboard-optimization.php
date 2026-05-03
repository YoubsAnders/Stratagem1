<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Dashboard Optimization Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains configuration options for the optimized dashboard
    | implementation. You can control various aspects of performance
    | optimization through these settings.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Enable Optimized Dashboard
    |--------------------------------------------------------------------------
    |
    | Set this to true to replace the default dashboard with the optimized
    | version. When false, the optimized dashboard will be available at
    | /dashboard-optimized route for testing.
    |
    */

    'enabled' => env('DASHBOARD_OPTIMIZATION_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Cache Configuration
    |--------------------------------------------------------------------------
    |
    | Configure cache TTL (Time To Live) values for different types of
    | dashboard data. Values are in seconds.
    |
    */

    'cache' => [
        'stats_ttl' => env('DASHBOARD_CACHE_TTL_STATS', 900),        // 15 minutes
        'charts_ttl' => env('DASHBOARD_CACHE_TTL_CHARTS', 600),     // 10 minutes
        'recent_ttl' => env('DASHBOARD_CACHE_TTL_RECENT', 300),     // 5 minutes
        'aggregates_ttl' => env('DASHBOARD_CACHE_TTL_AGGREGATES', 1800), // 30 minutes
        
        // Cache store to use for dashboard data
        'store' => env('DASHBOARD_CACHE_STORE', 'redis'),
        
        // Cache key prefix
        'prefix' => env('DASHBOARD_CACHE_PREFIX', 'dashboard_opt'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Performance Monitoring
    |--------------------------------------------------------------------------
    |
    | Configuration for dashboard performance monitoring and alerting.
    |
    */

    'monitoring' => [
        'enabled' => env('DASHBOARD_MONITORING_ENABLED', true),
        
        // Slow query threshold in milliseconds
        'slow_query_threshold' => env('DASHBOARD_SLOW_QUERY_THRESHOLD', 1000),
        
        // Memory usage threshold in bytes
        'memory_threshold' => env('DASHBOARD_MEMORY_THRESHOLD', 134217728), // 128MB
        
        // Performance metrics retention in hours
        'metrics_retention_hours' => env('DASHBOARD_METRICS_RETENTION', 168), // 7 days
        
        // Enable automatic performance alerts
        'alerts_enabled' => env('DASHBOARD_ALERTS_ENABLED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Materialized View Configuration
    |--------------------------------------------------------------------------
    |
    | Settings for the dashboard materialized view refresh strategy.
    |
    */

    'materialized_view' => [
        // Automatic refresh interval in minutes
        'refresh_interval' => env('DASHBOARD_REFRESH_INTERVAL', 15),
        
        // Enable concurrent refresh (PostgreSQL only)
        'concurrent_refresh' => env('DASHBOARD_CONCURRENT_REFRESH', true),
        
        // Data retention period for materialized view (in days)
        'data_retention_days' => env('DASHBOARD_DATA_RETENTION_DAYS', 365),
    ],

    /*
    |--------------------------------------------------------------------------
    | Frontend Optimization
    |--------------------------------------------------------------------------
    |
    | Configuration for frontend performance optimizations.
    |
    */

    'frontend' => [
        // Enable lazy loading by default
        'lazy_loading_enabled' => env('DASHBOARD_LAZY_LOADING', true),
        
        // Enable virtual scrolling for large datasets
        'virtual_scrolling_enabled' => env('DASHBOARD_VIRTUAL_SCROLLING', true),
        
        // Chart animation duration in milliseconds
        'chart_animation_duration' => env('DASHBOARD_CHART_ANIMATION', 750),
        
        // Debounce delay for search/filter operations in milliseconds
        'debounce_delay' => env('DASHBOARD_DEBOUNCE_DELAY', 300),
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue Configuration
    |--------------------------------------------------------------------------
    |
    | Settings for background job processing related to dashboard optimization.
    |
    */

    'queue' => [
        // Queue name for dashboard refresh jobs
        'refresh_queue' => env('DASHBOARD_REFRESH_QUEUE', 'dashboard-global'),
        
        // Queue name for service-specific refresh jobs
        'service_queue' => env('DASHBOARD_SERVICE_QUEUE', 'dashboard-service'),
        
        // Maximum job attempts
        'max_attempts' => env('DASHBOARD_JOB_MAX_ATTEMPTS', 3),
        
        // Job timeout in seconds
        'job_timeout' => env('DASHBOARD_JOB_TIMEOUT', 300),
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Optimization
    |--------------------------------------------------------------------------
    |
    | Database-specific optimization settings.
    |
    */

    'database' => [
        // Enable query result streaming for large datasets
        'streaming_enabled' => env('DASHBOARD_STREAMING_ENABLED', true),
        
        // Chunk size for processing large datasets
        'chunk_size' => env('DASHBOARD_CHUNK_SIZE', 1000),
        
        // Enable database connection pooling
        'connection_pooling' => env('DASHBOARD_CONNECTION_POOLING', true),
        
        // Read replica configuration (if available)
        'use_read_replica' => env('DASHBOARD_USE_READ_REPLICA', false),
        'read_replica_connection' => env('DASHBOARD_READ_REPLICA_CONNECTION', 'mysql_read'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Feature Flags
    |--------------------------------------------------------------------------
    |
    | Enable or disable specific optimization features for gradual rollout.
    |
    */

    'features' => [
        'materialized_views' => env('DASHBOARD_FEATURE_MATERIALIZED_VIEWS', true),
        'advanced_caching' => env('DASHBOARD_FEATURE_ADVANCED_CACHING', true),
        'performance_monitoring' => env('DASHBOARD_FEATURE_PERFORMANCE_MONITORING', true),
        'lazy_loading' => env('DASHBOARD_FEATURE_LAZY_LOADING', true),
        'virtual_scrolling' => env('DASHBOARD_FEATURE_VIRTUAL_SCROLLING', true),
        'background_refresh' => env('DASHBOARD_FEATURE_BACKGROUND_REFRESH', true),
    ],

];