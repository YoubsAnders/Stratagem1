<?php

namespace App\Livewire\ContinuousCrawler;

use Livewire\Component;
use Illuminate\Support\Facades\Log;
use App\Models\ContinuousCrawlerConfig;

class Configuration extends Component
{
    public $config = [];
    public $isLoading = false;
    public $isSaving = false;
    public $successMessage = '';
    public $errorMessage = '';

    protected $rules = [
        // Basic Settings (existing fields)
        'config.interval_hours' => 'required|integer|min:1|max:168',
        'config.max_concurrent_executions' => 'required|integer|min:1|max:10',
        'config.memory_limit_mb' => 'required|integer|min:1024|max:8192',
        'config.cpu_limit_percent' => 'required|integer|min:10|max:100',
        'config.execution_timeout_minutes' => 'required|integer|min:5|max:480',
        'config.max_retries' => 'required|integer|min:0|max:10',
        'config.retry_delay_minutes' => 'required|integer|min:1|max:1440',
        'config.failure_threshold' => 'required|integer|min:1|max:20',
        
        // Peak Hours (existing fields)
        'config.peak_hours.enabled' => 'boolean',
        'config.peak_hours.start_hour' => 'required|integer|min:0|max:23',
        'config.peak_hours.end_hour' => 'required|integer|min:0|max:23',
        'config.peak_hours.reduced_interval_hours' => 'required|integer|min:1|max:168',
        
        // Priority Weights (existing fields)
        'config.priority_weights.high' => 'required|numeric|min:0.1|max:5',
        'config.priority_weights.medium' => 'required|numeric|min:0.1|max:5',
        'config.priority_weights.low' => 'required|numeric|min:0.1|max:5',
        
        // Notifications (existing fields)
        'config.notifications.service_failure' => 'boolean',
        'config.notifications.execution_failure' => 'boolean',
        'config.notifications.resource_warning' => 'boolean',
        'config.notifications.configuration_change' => 'boolean',
        
        // Laravel API Configuration
        'config.laravel_api.base_url' => 'required|url',
        'config.laravel_api.bearer_token' => 'required|string|min:10',
        'config.laravel_api.timeout' => 'required|integer|min:5|max:300',
        'config.laravel_api.max_retries' => 'required|integer|min:0|max:10',
        'config.laravel_api.retry_delay' => 'required|integer|min:1|max:60',
        
        // Crawler Basic Settings
        'config.crawler.max_concurrent_requests' => 'required|integer|min:1|max:20',
        'config.crawler.request_timeout' => 'required|integer|min:5|max:300',
        'config.crawler.max_retries_per_request' => 'required|integer|min:0|max:10',
        'config.crawler.delay_between_requests' => 'required|integer|min:0|max:60',
        
        // Anti-Ban Configuration
        'config.anti_ban.enabled' => 'boolean',
        'config.anti_ban.rate_limit_per_domain' => 'required|integer|min:1|max:1000',
        'config.anti_ban.global_rate_limit' => 'required|integer|min:10|max:10000',
        'config.anti_ban.max_retries' => 'required|integer|min:0|max:10',
        'config.anti_ban.max_proxy_failures' => 'required|integer|min:0|max:20',
        'config.anti_ban.vary_sec_ch_ua' => 'boolean',
        'config.anti_ban.rotate_accept_language' => 'boolean',
        'config.anti_ban.randomize_viewport' => 'boolean',
        'config.anti_ban.add_referrer' => 'boolean',
        'config.anti_ban.add_sec_fetch_headers' => 'boolean',
        'config.anti_ban.session_persistence' => 'boolean',
        'config.anti_ban.rotate_headers' => 'boolean',
        'config.anti_ban.simulate_mouse_movement' => 'boolean',
        'config.anti_ban.handle_javascript' => 'boolean',
        'config.anti_ban.fingerprint_randomization' => 'boolean',
        'config.anti_ban.rotate_fingerprints' => 'boolean',
        'config.anti_ban.fingerprint_consistency' => 'boolean',
        'config.anti_ban.random_delays.min' => 'required|numeric|min:0.1|max:5',
        'config.anti_ban.random_delays.max' => 'required|numeric|min:0.1|max:10',
        
        // Logging Configuration
        'config.logging.level' => 'required|in:DEBUG,INFO,WARNING,ERROR,CRITICAL',
        'config.logging.format' => 'required|string|min:10',
        'config.logging.file' => 'required|string|min:5',
        
        // NLP Configuration
        'config.nlp.language_detection' => 'boolean',
        'config.nlp.entity_extraction' => 'boolean',
        'config.nlp.sentiment_analysis' => 'boolean',
        'config.nlp.topic_tagging' => 'boolean',
        'config.nlp.content_summarization' => 'boolean',
        
        // Content Extraction Configuration
        'config.content_extraction.use_trafilatura' => 'boolean',
        'config.content_extraction.fallback_to_beautifulsoup' => 'boolean',
        'config.content_extraction.extract_metadata' => 'boolean',
        'config.content_extraction.clean_html' => 'boolean',
        
        // Content Freshness Configuration
        'config.content_freshness.enabled' => 'boolean',
        'config.content_freshness.max_age_months' => 'required|integer|min:1|max:24',
        'config.content_freshness.fallback_to_current_date' => 'boolean',
        'config.content_freshness.strict_mode' => 'boolean',
        
        // Dynamic Crawler Selection Configuration
        'config.dynamic_crawler_selection.min_samples_for_decision' => 'required|integer|min:1|max:100',
        'config.dynamic_crawler_selection.confidence_threshold' => 'required|numeric|min:0.1|max:1.0',
        'config.dynamic_crawler_selection.adaptation_rate' => 'required|numeric|min:0.01|max:1.0',
        'config.dynamic_crawler_selection.performance_window_hours' => 'required|integer|min:1|max:168',
        'config.dynamic_crawler_selection.performance_data_file' => 'required|string|min:5',
        'config.dynamic_crawler_selection.selector_data_file' => 'required|string|min:5',
        
        // Social Media API Credentials
        'config.social_media_apis.twitter_bearer_token' => 'nullable|string|min:10',
        'config.social_media_apis.linkedin_access_token' => 'nullable|string|min:10',
        'config.social_media_apis.facebook_access_token' => 'nullable|string|min:10',
        'config.social_media_apis.instagram_access_token' => 'nullable|string|min:10',
        'config.social_media_apis.reddit_client_id' => 'nullable|string|min:5',
        'config.social_media_apis.reddit_client_secret' => 'nullable|string|min:5',
        'config.social_media_apis.reddit_user_agent' => 'required|string|min:5',
        
        // News API Credentials
        'config.news_api.api_key' => 'nullable|string|min:10',
        'config.news_api.max_articles_per_query' => 'required|integer|min:1|max:1000',
        'config.news_api.lookback_days' => 'required|integer|min:1|max:365',
    ];

    public function mount()
    {
        $this->loadConfiguration();
    }

    public function loadConfiguration()
    {
        try {
            $this->isLoading = true;
            $this->errorMessage = '';

            $configs = ContinuousCrawlerConfig::all()->pluck('value', 'key')->toArray();
            $this->config = $configs;

        } catch (\Exception $e) {
            $this->errorMessage = 'Error loading configuration: ' . $e->getMessage();
            Log::error('Error loading continuous crawler configuration: ' . $e->getMessage());
        } finally {
            $this->isLoading = false;
        }
    }

    public function saveConfiguration()
    {
        try {
            $this->validate();
            $this->isSaving = true;
            $this->errorMessage = '';
            $this->successMessage = '';

            foreach ($this->config as $key => $value) {
                ContinuousCrawlerConfig::updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => is_array($value) ? $value : $value,
                        'updated_at' => now()
                    ]
                );
            }

            $this->successMessage = 'Configuration saved successfully!';

        } catch (\Exception $e) {
            $this->errorMessage = 'Error saving configuration: ' . $e->getMessage();
            Log::error('Error saving continuous crawler configuration: ' . $e->getMessage());
        } finally {
            $this->isSaving = false;
        }
    }

    public function resetToDefaults()
    {
        // Reset all configuration fields to their default values
        $this->config = [
            // Basic Settings (existing fields)
            'interval_hours' => 3,
            'max_concurrent_executions' => 2,
            'memory_limit_mb' => 6144,
            'cpu_limit_percent' => 80,
            'execution_timeout_minutes' => 60,
            'max_retries' => 3,
            'retry_delay_minutes' => 15,
            'failure_threshold' => 3,
            
            // Peak Hours (existing fields)
            'peak_hours' => [
                'enabled' => true,
                'start_hour' => 22,
                'end_hour' => 6,
                'reduced_interval_hours' => 6
            ],
            
            // Priority Weights (existing fields)
            'priority_weights' => [
                'high' => 1.0,
                'medium' => 1.5,
                'low' => 2.0
            ],
            
            // Notifications (existing fields)
            'notifications' => [
                'service_failure' => true,
                'execution_failure' => true,
                'resource_warning' => true,
                'configuration_change' => false
            ],
            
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
    }

    public function render()
    {
        return view('livewire.continuous-crawler.configuration');
    }
}