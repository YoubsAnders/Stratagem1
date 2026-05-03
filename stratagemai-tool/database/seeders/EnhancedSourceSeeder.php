<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Source;
use App\Models\Service;
use Illuminate\Support\Str;
use Carbon\Carbon;

class EnhancedSourceSeeder extends Seeder
{
    /**
     * Run the database seeds with working news sources
     * Covering Cameroon, CEMAC, Africa, and Global sources
     */
    public function run(): void
    {
        $services = Service::all();

        if ($services->isEmpty()) {
            $this->command->warn('Services must be seeded first! Skipping EnhancedSourceSeeder.');
            return;
        }

        $sourcesData = [
            // CAMEROON NEWS SOURCES
            [
                'name' => 'Cameroon Tribune Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.cameroon-tribune.cm/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.article-content p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'CameroonWeb News Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.cameroonweb.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.article-content p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Journal du Cameroun Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.journalducameroun.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.article-content p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Camer.be News Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.camer.be/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.article-content p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Business in Cameroon Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.businessincameroon.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.article-content p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Investir au Cameroun Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.investiraucameroun.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.article-content p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],

            // CEMAC REGION NEWS SOURCES
            [
                'name' => 'Gabonreview Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.gabonreview.com/',
                'target_elements_css_selectors' => json_encode(['h2 a', '.article-content p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Brazzaville-Adiac Congo Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.adiac-congo.com/',
                'target_elements_css_selectors' => json_encode(['h2 a', '.article-content p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Centrafrique Presse Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.centrafrique-presse.com/',
                'target_elements_css_selectors' => json_encode(['h2 a', '.article-content p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Guinea Ecuatorial Press Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.guineaecuatorialpress.com/',
                'target_elements_css_selectors' => json_encode(['h2 a', '.article-content p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],

            // AFRICAN NEWS SOURCES
            [
                'name' => 'AllAfrica News Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://allafrica.com/',
                'target_elements_css_selectors' => json_encode(['h4 a', '.body p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'News24 South Africa Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.news24.com/',
                'target_elements_css_selectors' => json_encode(['h4 a', '.body p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Nation Kenya Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://nation.africa/',
                'target_elements_css_selectors' => json_encode(['h4 a', '.body p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Premium Times Nigeria Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.premiumtimesng.com/',
                'target_elements_css_selectors' => json_encode(['h4 a', '.body p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Punch Nigeria Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://punchng.com/',
                'target_elements_css_selectors' => json_encode(['h4 a', '.body p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Business Day Nigeria Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://businessday.ng/',
                'target_elements_css_selectors' => json_encode(['h4 a', '.body p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Ghana Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.ghanaweb.com/',
                'target_elements_css_selectors' => json_encode(['h4 a', '.body p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Joy Online Ghana Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.myjoyonline.com/',
                'target_elements_css_selectors' => json_encode(['h4 a', '.body p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'The Herald Zimbabwe Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.herald.co.zw/',
                'target_elements_css_selectors' => json_encode(['h4 a', '.body p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Morocco World News Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.moroccoworldnews.com/',
                'target_elements_css_selectors' => json_encode(['h4 a', '.body p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Egypt Independent Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.egyptindependent.com/',
                'target_elements_css_selectors' => json_encode(['h4 a', '.body p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Mail & Guardian South Africa Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://mg.co.za/',
                'target_elements_css_selectors' => json_encode(['h4 a', '.body p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'African Business Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://african.business/',
                'target_elements_css_selectors' => json_encode(['h4 a', '.body p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],

            // GLOBAL NEWS SOURCES
            [
                'name' => 'BBC News Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.bbc.com/news',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'The Verge Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.theverge.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'CNN Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://edition.cnn.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Wired Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.wired.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'NY Times Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.nytimes.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Forbes Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.forbes.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Business Insider Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.businessinsider.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Quartz Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://qz.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Financial Times Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.ft.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'The Economist Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.economist.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'BBC World News Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.bbc.com/news/world',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'CNN International Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://edition.cnn.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Al Jazeera English Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.aljazeera.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Deutsche Welle English Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.dw.com/en/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Guardian International Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.theguardian.com/international',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Associated Press News Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://apnews.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'New York Times International Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.nytimes.com/section/world',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Financial Times Global Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.ft.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Economist Global Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.economist.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'TIME Magazine Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://time.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
            [
                'name' => 'Newsweek International Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.newsweek.com/',
                'target_elements_css_selectors' => json_encode(['h3 a', '.story-body__inner p']),
                'rate_limit_ms' => 2000,
                'timeout_seconds' => 30,
            ],
        ];

        foreach ($sourcesData as $sourceData) {
            // Add all required fields matching your source table structure
            $sourceData['id'] = (string) Str::uuid();
            $sourceData['endpoint_path'] = null;
            $sourceData['api_key'] = null;
            $sourceData['auth_header'] = null;
            $sourceData['max_results_per_source'] = 50;
            $sourceData['enable_javascript_rendering'] = false;
            $sourceData['crawl_depth_links'] = 2;
            $sourceData['user_agent_pool'] = null;
            $sourceData['proxy_config'] = null;
            $sourceData['include_url_patterns'] = null;
            $sourceData['exclude_url_patterns'] = json_encode(['/wp-admin/', '/admin/', '/login/', '/register/']);
            $sourceData['is_active'] = true;
            $sourceData['service_id'] = $services->random()->id;
            $sourceData['created_at'] = Carbon::now();
            $sourceData['updated_at'] = Carbon::now();

            Source::firstOrCreate(
                ['name' => $sourceData['name']],
                $sourceData
            );
        }

        $this->command->info('Enhanced Source Seeder completed! Added working news sources covering Cameroon, CEMAC, Africa, and Global sources.');
    }
}
