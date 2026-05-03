<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ContinuousCrawlerConfig;

class ComprehensiveCrawlerConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $configurations = [
            // Laravel API Configuration
            'laravel_api' => [
                'base_url' => 'http://localhost:8000/api/v1',
                'bearer_token' => 'your-api-token-here',
                'timeout' => 30,
                'max_retries' => 3,
                'retry_delay' => 5
            ],

            // Crawler Basic Settings
            'crawler' => [
                'max_concurrent_requests' => 5,
                'request_timeout' => 30,
                'max_retries_per_request' => 3,
                'delay_between_requests' => 2
            ],

            // Anti-Ban Configuration
            'anti_ban' => [
                'enabled' => true,
                'rate_limit_per_domain' => 50,
                'global_rate_limit' => 300,
                'max_retries' => 3,
                'max_proxy_failures' => 5,
                'proxies' => [],
                'user_agents' => [
                    "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
                    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
                    "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
                    "Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:109.0) Gecko/20100101 Firefox/119.0",
                    "Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:109.0) Gecko/20100101 Firefox/119.0",
                    "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Safari/605.1.15",
                    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 Edg/120.0.0.0",
                    "Mozilla/5.0 (Linux; Android 10; SM-G981B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36",
                    "Mozilla/5.0 (iPhone; CPU iPhone OS 17_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Mobile/15E148 Safari/604.1"
                ],
                'vary_sec_ch_ua' => true,
                'rotate_accept_language' => true,
                'randomize_viewport' => true,
                'add_referrer' => true,
                'add_sec_fetch_headers' => true,
                'session_persistence' => true,
                'rotate_headers' => true,
                'simulate_mouse_movement' => false,
                'handle_javascript' => false,
                'fingerprint_randomization' => true,
                'rotate_fingerprints' => true,
                'fingerprint_consistency' => true,
                'random_delays' => [
                    'min' => 0.2,
                    'max' => 0.8
                ]
            ],

            // Logging Configuration
            'logging' => [
                'level' => 'INFO',
                'format' => '%(asctime)s - %(name)s - %(levelname)s - %(message)s',
                'file' => 'logs/crawler.log'
            ],

            // NLP Configuration
            'nlp' => [
                'language_detection' => true,
                'entity_extraction' => true,
                'sentiment_analysis' => true,
                'topic_tagging' => true,
                'content_summarization' => false
            ],

            // Content Extraction Configuration
            'content_extraction' => [
                'use_trafilatura' => true,
                'fallback_to_beautifulsoup' => true,
                'extract_metadata' => true,
                'clean_html' => true
            ],

            // Content Freshness Configuration
            'content_freshness' => [
                'enabled' => true,
                'max_age_months' => 6,
                'fallback_to_current_date' => true,
                'strict_mode' => false
            ],

            // Dynamic Crawler Selection Configuration
            'dynamic_crawler_selection' => [
                'min_samples_for_decision' => 5,
                'confidence_threshold' => 0.7,
                'adaptation_rate' => 0.1,
                'performance_window_hours' => 24,
                'performance_data_file' => 'data/crawler_performance.json',
                'selector_data_file' => 'data/selector_performance.json'
            ],

            // Social Media API Credentials
            'social_media_apis' => [
                'twitter_bearer_token' => 'your_twitter_bearer_token_here',
                'linkedin_access_token' => 'your_linkedin_access_token_here',
                'facebook_access_token' => 'your_facebook_access_token_here',
                'instagram_access_token' => 'your_instagram_access_token_here',
                'reddit_client_id' => 'your_reddit_client_id_here',
                'reddit_client_secret' => 'your_reddit_client_secret_here',
                'reddit_user_agent' => 'StratagemAI-Crawler/1.0'
            ],

            // News API Credentials
            'news_api' => [
                'api_key' => 'your_news_api_key_here',
                'max_articles_per_query' => 100,
                'lookback_days' => 7
            ],

            // Test Sources Configuration
            'test_sources' => [
                [
                    'name' => 'Test News Site',
                    'url' => 'http://httpbin.org/html',
                    'type' => 'web',
                    'priority' => 'medium'
                ]
            ]
        ];

        foreach ($configurations as $key => $value) {
            ContinuousCrawlerConfig::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }
    }
}