<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class CrawlerStat extends Model
{
    use HasFactory;

    protected $fillable = [
        'stat_type',
        'stat_date',
        'stat_timestamp',
        
        // Keywords & Competitors
        'total_keywords', 'active_keywords', 'inactive_keywords', 'keywords_due_for_crawling',
        'keywords_pending', 'keywords_in_progress', 'keywords_completed', 'keywords_failed',
        'total_competitors', 'active_competitors', 'inactive_competitors', 'competitors_due_for_crawling',
        'competitors_pending', 'competitors_in_progress', 'competitors_completed', 'competitors_failed',
        
        // Captured Data
        'captured_today', 'captured_yesterday', 'captured_this_week', 'captured_last_week',
        'captured_this_month', 'captured_last_month', 'captured_total',
        
        // Performance
        'total_web_crawls', 'successful_web_crawls', 'failed_web_crawls', 'web_crawl_success_rate',
        'total_rss_items', 'total_rss_matches', 'rss_match_rate',
        'total_continuous_crawls', 'successful_continuous_crawls', 'failed_continuous_crawls', 'continuous_crawl_success_rate',
        
        // Usage Breakdown
        'web_crawler_usage', 'playwright_crawler_usage', 'fallback_crawler_usage', 'rss_crawler_usage',
        
        // RSS Feeds
        'rss_feeds_active', 'rss_feeds_unstable', 'rss_feeds_inactive', 'rss_feeds_total',
        
        // System Performance
        'avg_crawl_duration', 'avg_response_time', 'concurrent_crawls', 'queue_size',
        
        // Errors
        'timeout_errors', 'connection_errors', 'parsing_errors', 'rate_limit_hits', 'total_errors',
        
        // JSON fields
        'recent_crawls', 'recent_errors', 'top_performing_keywords', 'top_performing_competitors',
        'crawler_config', 'system_info',
        
        'last_updated'
    ];

    protected $casts = [
        'stat_date' => 'date',
        'stat_timestamp' => 'datetime',
        'last_updated' => 'datetime',
        'web_crawl_success_rate' => 'decimal:2',
        'rss_match_rate' => 'decimal:2',
        'continuous_crawl_success_rate' => 'decimal:2',
        'avg_crawl_duration' => 'decimal:2',
        'avg_response_time' => 'decimal:2',
        'recent_crawls' => 'array',
        'recent_errors' => 'array',
        'top_performing_keywords' => 'array',
        'top_performing_competitors' => 'array',
        'crawler_config' => 'array',
        'system_info' => 'array'
    ];

    /**
     * Get the latest realtime stats
     */
    public static function getLatestRealtimeStats()
    {
        return self::where('stat_type', 'realtime')
            ->orderBy('last_updated', 'desc')
            ->first();
    }

    /**
     * Get daily stats for a specific date
     */
    public static function getDailyStats($date = null)
    {
        $date = $date ?: today();
        
        return self::where('stat_type', 'daily')
            ->where('stat_date', $date)
            ->first();
    }

    /**
     * Get weekly stats for a specific week
     */
    public static function getWeeklyStats($startOfWeek = null)
    {
        $startOfWeek = $startOfWeek ?: now()->startOfWeek();
        
        return self::where('stat_type', 'weekly')
            ->where('stat_date', $startOfWeek)
            ->first();
    }

    /**
     * Get monthly stats for a specific month
     */
    public static function getMonthlyStats($year = null, $month = null)
    {
        $year = $year ?: now()->year;
        $month = $month ?: now()->month;
        
        $date = Carbon::create($year, $month, 1);
        
        return self::where('stat_type', 'monthly')
            ->where('stat_date', $date)
            ->first();
    }

    /**
     * Update or create realtime stats
     */
    public static function updateRealtimeStats($data)
    {
        return self::updateOrCreate(
            ['stat_type' => 'realtime'],
            array_merge($data, [
                'stat_timestamp' => now(),
                'last_updated' => now()
            ])
        );
    }

    /**
     * Update or create daily stats
     */
    public static function updateDailyStats($date, $data)
    {
        return self::updateOrCreate(
            [
                'stat_type' => 'daily',
                'stat_date' => $date
            ],
            array_merge($data, [
                'stat_timestamp' => now(),
                'last_updated' => now()
            ])
        );
    }

    /**
     * Get comprehensive stats summary for UI
     */
    public function getStatsSummary()
    {
        return [
            'keywords' => [
                'total' => $this->total_keywords,
                'active' => $this->active_keywords,
                'inactive' => $this->inactive_keywords,
                'due_for_crawling' => $this->keywords_due_for_crawling,
                'pending' => $this->keywords_pending,
                'in_progress' => $this->keywords_in_progress,
                'completed' => $this->keywords_completed,
                'failed' => $this->keywords_failed
            ],
            'competitors' => [
                'total' => $this->total_competitors,
                'active' => $this->active_competitors,
                'inactive' => $this->inactive_competitors,
                'due_for_crawling' => $this->competitors_due_for_crawling,
                'pending' => $this->competitors_pending,
                'in_progress' => $this->competitors_in_progress,
                'completed' => $this->competitors_completed,
                'failed' => $this->competitors_failed
            ],
            'captured' => [
                'today' => $this->captured_today,
                'yesterday' => $this->captured_yesterday,
                'this_week' => $this->captured_this_week,
                'last_week' => $this->captured_last_week,
                'this_month' => $this->captured_this_month,
                'last_month' => $this->captured_last_month,
                'total' => $this->captured_total
            ],
            'performance' => [
                'web_crawls' => $this->total_web_crawls,
                'successful_web_crawls' => $this->successful_web_crawls,
                'failed_web_crawls' => $this->failed_web_crawls,
                'web_success_rate' => $this->web_crawl_success_rate,
                'rss_items' => $this->total_rss_items,
                'rss_matches' => $this->total_rss_matches,
                'rss_match_rate' => $this->rss_match_rate,
                'continuous_crawls' => $this->total_continuous_crawls,
                'continuous_success_rate' => $this->continuous_crawl_success_rate
            ],
            'crawler_usage' => [
                'web' => $this->web_crawler_usage,
                'playwright' => $this->playwright_crawler_usage,
                'fallback' => $this->fallback_crawler_usage,
                'rss' => $this->rss_crawler_usage
            ],
            'rss_feeds' => [
                'active' => $this->rss_feeds_active,
                'unstable' => $this->rss_feeds_unstable,
                'inactive' => $this->rss_feeds_inactive,
                'total' => $this->rss_feeds_total
            ],
            'system' => [
                'avg_crawl_duration' => $this->avg_crawl_duration,
                'avg_response_time' => $this->avg_response_time,
                'concurrent_crawls' => $this->concurrent_crawls,
                'queue_size' => $this->queue_size
            ],
            'errors' => [
                'timeout' => $this->timeout_errors,
                'connection' => $this->connection_errors,
                'parsing' => $this->parsing_errors,
                'rate_limit' => $this->rate_limit_hits,
                'total' => $this->total_errors
            ],
            'recent_activity' => [
                'crawls' => $this->recent_crawls ?? [],
                'errors' => $this->recent_errors ?? [],
                'top_keywords' => $this->top_performing_keywords ?? [],
                'top_competitors' => $this->top_performing_competitors ?? []
            ],
            'metadata' => [
                'crawler_config' => $this->crawler_config ?? [],
                'system_info' => $this->system_info ?? [],
                'last_updated' => $this->last_updated,
                'stat_timestamp' => $this->stat_timestamp
            ]
        ];
    }

    /**
     * Get stats for Laravel UI compatibility (legacy format)
     */
    public function getLegacyStatsFormat()
    {
        return [
            'keywords' => [
                'total' => $this->total_keywords,
                'active' => $this->active_keywords,
                'due_for_crawling' => $this->keywords_due_for_crawling
            ],
            'competitors' => [
                'total' => $this->total_competitors,
                'active' => $this->active_competitors,
                'due_for_crawling' => $this->competitors_due_for_crawling
            ],
            'captured_today' => $this->captured_today,
            'captured_week' => $this->captured_this_week,
            'captured_month' => $this->captured_this_month
        ];
    }

    /**
     * Get performance stats for Laravel UI compatibility (legacy format)
     */
    public function getLegacyPerformanceFormat()
    {
        return [
            'total_web_crawls' => $this->total_web_crawls,
            'total_rss_items' => $this->total_rss_items,
            'total_rss_matches' => $this->total_rss_matches,
            'rss_match_rate' => $this->rss_match_rate,
            'success_rate' => $this->web_crawl_success_rate,
            'crawler_usage' => [
                'web' => $this->web_crawler_usage,
                'playwright' => $this->playwright_crawler_usage,
                'fallback' => $this->fallback_crawler_usage
            ],
            'rss_feeds' => [
                'active' => $this->rss_feeds_active,
                'unstable' => $this->rss_feeds_unstable,
                'inactive' => $this->rss_feeds_inactive
            ]
        ];
    }
}