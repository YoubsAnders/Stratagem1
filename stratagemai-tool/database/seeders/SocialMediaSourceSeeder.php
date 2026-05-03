<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Source;
use App\Models\Service;
use Illuminate\Support\Str;
use Carbon\Carbon;

class SocialMediaSourceSeeder extends Seeder
{
    /**
     * Social Media Sources Seeder
     * Add this to your main SourceSeeder or run separately
     */
    public function run(): void
    {
        $services = Service::all();

        if ($services->isEmpty()) {
            $this->command->warn('Services must be seeded first! Skipping SocialMediaSourceSeeder.');
            return;
        }

        $socialMediaSources = [
            // Twitter/X Platform
            [
                'name' => 'Twitter API v2 Scraper',
                'type' => 'social_media_api',
                'base_url' => 'https://api.twitter.com/2/',
                'endpoint_path' => 'tweets/search/recent',
                'api_key' => 'CONFIGURE_TWITTER_BEARER_TOKEN', // Configure in your source management
                'auth_header' => 'Bearer',
                'max_results_per_source' => 100,
                'rate_limit_ms' => 1000,
                'timeout_seconds' => 30,
            ],

            // Facebook Platform
            [
                'name' => 'Facebook Graph API Scraper',
                'type' => 'social_media_api',
                'base_url' => 'https://graph.facebook.com/v18.0/',
                'endpoint_path' => 'search',
                'api_key' => 'CONFIGURE_FACEBOOK_ACCESS_TOKEN', // Configure in your source management
                'auth_header' => null,
                'max_results_per_source' => 50,
                'rate_limit_ms' => 18000, // 200 calls per hour = 18 seconds between calls
                'timeout_seconds' => 30,
            ],

            // Instagram Platform
            [
                'name' => 'Instagram Graph API Scraper',
                'type' => 'social_media_api',
                'base_url' => 'https://graph.instagram.com/',
                'endpoint_path' => 'me/media',
                'api_key' => 'CONFIGURE_INSTAGRAM_ACCESS_TOKEN', // Configure in your source management
                'auth_header' => null,
                'max_results_per_source' => 50,
                'rate_limit_ms' => 18000,
                'timeout_seconds' => 30,
            ],

            // LinkedIn Platform
            [
                'name' => 'LinkedIn API v2 Scraper',
                'type' => 'social_media_api',
                'base_url' => 'https://api.linkedin.com/v2/',
                'endpoint_path' => 'shares',
                'api_key' => 'CONFIGURE_LINKEDIN_ACCESS_TOKEN', // Configure in your source management
                'auth_header' => 'Bearer',
                'max_results_per_source' => 50,
                'rate_limit_ms' => 5000,
                'timeout_seconds' => 30,
            ],

            // YouTube Platform
            [
                'name' => 'YouTube Data API Scraper',
                'type' => 'social_media_api',
                'base_url' => 'https://www.googleapis.com/youtube/v3/',
                'endpoint_path' => 'search',
                'api_key' => 'CONFIGURE_YOUTUBE_API_KEY', // Configure in your source management
                'auth_header' => null,
                'max_results_per_source' => 50,
                'rate_limit_ms' => 1000,
                'timeout_seconds' => 30,
            ],

            // Reddit Platform
            [
                'name' => 'Reddit API Scraper',
                'type' => 'social_media_api',
                'base_url' => 'https://oauth.reddit.com/',
                'endpoint_path' => 'r/all/search',
                'api_key' => 'CONFIGURE_REDDIT_CLIENT_SECRET', // Configure in your source management
                'auth_header' => 'Bearer',
                'max_results_per_source' => 100,
                'rate_limit_ms' => 1000,
                'timeout_seconds' => 30,
            ],

            // TikTok Platform (Web Scraping approach due to API limitations)
            [
                'name' => 'TikTok Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.tiktok.com/',
                'endpoint_path' => null,
                'api_key' => null,
                'auth_header' => null,
                'target_elements_css_selectors' => json_encode(['.video-feed-item-wrapper', '.video-meta-caption']),
                'enable_javascript_rendering' => true,
                'max_results_per_source' => 25,
                'rate_limit_ms' => 5000, // Be very respectful with TikTok
                'timeout_seconds' => 45,
            ],

            // Telegram Platform
            [
                'name' => 'Telegram Bot API Scraper',
                'type' => 'social_media_api',
                'base_url' => 'https://api.telegram.org/bot',
                'endpoint_path' => 'getUpdates',
                'api_key' => 'CONFIGURE_TELEGRAM_BOT_TOKEN', // Configure in your source management
                'auth_header' => null,
                'max_results_per_source' => 100,
                'rate_limit_ms' => 1000,
                'timeout_seconds' => 30,
            ],

            // WhatsApp Business Platform (Limited scope)
            [
                'name' => 'WhatsApp Business API Scraper',
                'type' => 'social_media_api',
                'base_url' => 'https://graph.facebook.com/v18.0/',
                'endpoint_path' => 'messages',
                'api_key' => 'CONFIGURE_WHATSAPP_ACCESS_TOKEN', // Configure in your source management
                'auth_header' => 'Bearer',
                'max_results_per_source' => 50,
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],

            // Discord Platform (Bot required)
            [
                'name' => 'Discord Bot API Scraper',
                'type' => 'social_media_api',
                'base_url' => 'https://discord.com/api/v10/',
                'endpoint_path' => 'channels/{channel_id}/messages',
                'api_key' => 'CONFIGURE_DISCORD_BOT_TOKEN', // Configure in your source management
                'auth_header' => 'Bot',
                'max_results_per_source' => 50,
                'rate_limit_ms' => 1000,
                'timeout_seconds' => 30,
            ],

            // Pinterest Platform
            [
                'name' => 'Pinterest API Scraper',
                'type' => 'social_media_api',
                'base_url' => 'https://api.pinterest.com/v5/',
                'endpoint_path' => 'pins/search',
                'api_key' => 'CONFIGURE_PINTEREST_ACCESS_TOKEN', // Configure in your source management
                'auth_header' => 'Bearer',
                'max_results_per_source' => 50,
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
        ];

        foreach ($socialMediaSources as $sourceData) {
            // Add all required fields matching your source table structure
            $sourceData['id'] = (string) Str::uuid();
            $sourceData['enable_javascript_rendering'] = $sourceData['enable_javascript_rendering'] ?? false;
            $sourceData['crawl_depth_links'] = 1;
            $sourceData['user_agent_pool'] = null;
            $sourceData['proxy_config'] = null;
            $sourceData['include_url_patterns'] = null;
            $sourceData['exclude_url_patterns'] = json_encode(['/privacy/', '/terms/', '/cookies/']);
            $sourceData['target_elements_css_selectors'] = $sourceData['target_elements_css_selectors'] ?? null;
            $sourceData['is_active'] = true;
            $sourceData['service_id'] = $services->random()->id;
            $sourceData['created_at'] = Carbon::now();
            $sourceData['updated_at'] = Carbon::now();

            Source::firstOrCreate(
                ['name' => $sourceData['name']],
                $sourceData
            );
        }

        $this->command->info('Social Media Source Seeder completed! Added 12 social media platform sources.');
    }
}
