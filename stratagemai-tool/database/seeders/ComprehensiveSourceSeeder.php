<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Source;
use App\Models\Service;
use Illuminate\Support\Str;
use Carbon\Carbon;

class ComprehensiveSourceSeeder extends Seeder
{
    /**
     * Run the database seeds with comprehensive news sources
     * Combines EnhancedSourceSeeder and sources.yaml data
     */
    public function run(): void
    {
        $services = Service::all();

        if ($services->isEmpty()) {
            $this->command->warn('Services must be seeded first! Skipping ComprehensiveSourceSeeder.');
            return;
        }

        $this->command->info('Starting comprehensive source seeding...');

        // Sources from sources.yaml (Port Douala specific)
        $this->seedPortDoualaSources($services);
        
        // Enhanced sources (Global coverage)
        $this->seedEnhancedSources($services);

        $this->command->info('Comprehensive Source Seeder completed!');
    }

    /**
     * Seed sources from sources.yaml (Port Douala specific)
     */
    private function seedPortDoualaSources($services): void
    {
        $this->command->info('Seeding Port Douala specific sources...');

        $sourceUrls = [
            'www.pak.cm',
            'www.legecam.cm', 
            'www.osidimbea.cm',
            'www.togo-port.net',
            'www.searates.com',
            'ecomatin.net',
            'fr.reingex.com',
            'www.africaintelligence.fr',
            'unctad.org/fr',
            'www.aivp.org',
            'www.prodevelop.es',
            'cncc.cm',
            'www.lemonde.fr',
            'www.sikafinance.com',
            'invest-time.com',
            'portsetcorridors.com',
            'leconomie.info',
            'fr.journalducameroun.com',
            'businessfinanceint.com',
            'www.aglgroup.com',
            'Afriquemedia.tv',
            'Persee.fr',
            'Pointafrique7.com',
            'lignesdedefense.ouest-france.fr',
            'www.alwihdainfo.com',
            'maritimafrica.com',
            'www.cameroon-tribune.cm',
            'www.nssf.org',
            'www.businessincameroon.com',
            'bloomfield-investment.com'
        ];

        foreach ($sourceUrls as $url) {
            $this->createSourceFromUrl($url, $services->first());
        }
    }

    /**
     * Seed enhanced sources (Global coverage)
     */
    private function seedEnhancedSources($services): void
    {
        $this->command->info('Seeding enhanced global sources...');

        $enhancedSources = [
            // CAMEROON NEWS SOURCES
            [
                'name' => 'Cameroon Tribune Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.cameroon-tribune.cm/',
                'target_elements_css_selectors' => ['h3 a', '.article-content p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'CameroonWeb News Scraper', 
                'type' => 'web_scrape',
                'base_url' => 'https://www.cameroonweb.com/',
                'target_elements_css_selectors' => ['h3 a', '.article-content p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Journal du Cameroun Web Scraper',
                'type' => 'web_scrape', 
                'base_url' => 'https://www.journalducameroun.com/',
                'target_elements_css_selectors' => ['h3 a', '.article-content p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Camer.be News Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.camer.be/',
                'target_elements_css_selectors' => ['h3 a', '.article-content p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Business in Cameroon Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.businessincameroon.com/',
                'target_elements_css_selectors' => ['h3 a', '.article-content p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Investir au Cameroun Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.investiraucameroun.com/',
                'target_elements_css_selectors' => ['h3 a', '.article-content p'],
                'rate_limit_ms' => 2000,
            ],

            // CEMAC REGION NEWS SOURCES
            [
                'name' => 'Gabonreview Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.gabonreview.com/',
                'target_elements_css_selectors' => ['h2 a', '.article-content p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Brazzaville-Adiac Congo Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.adiac-congo.com/',
                'target_elements_css_selectors' => ['h2 a', '.article-content p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Centrafrique Presse Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.centrafrique-presse.com/',
                'target_elements_css_selectors' => ['h2 a', '.article-content p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Guinea Ecuatorial Press Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.guineaecuatorialpress.com/',
                'target_elements_css_selectors' => ['h2 a', '.article-content p'],
                'rate_limit_ms' => 2000,
            ],

            // AFRICAN NEWS SOURCES
            [
                'name' => 'AllAfrica News Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://allafrica.com/',
                'target_elements_css_selectors' => ['h4 a', '.body p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'News24 South Africa Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.news24.com/',
                'target_elements_css_selectors' => ['h4 a', '.body p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Nation Kenya Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://nation.africa/',
                'target_elements_css_selectors' => ['h4 a', '.body p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Premium Times Nigeria Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.premiumtimesng.com/',
                'target_elements_css_selectors' => ['h4 a', '.body p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Punch Nigeria Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://punchng.com/',
                'target_elements_css_selectors' => ['h4 a', '.body p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Business Day Nigeria Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://businessday.ng/',
                'target_elements_css_selectors' => ['h4 a', '.body p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Ghana Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.ghanaweb.com/',
                'target_elements_css_selectors' => ['h4 a', '.body p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Joy Online Ghana Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.myjoyonline.com/',
                'target_elements_css_selectors' => ['h4 a', '.body p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'The Herald Zimbabwe Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.herald.co.zw/',
                'target_elements_css_selectors' => ['h4 a', '.body p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Morocco World News Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.moroccoworldnews.com/',
                'target_elements_css_selectors' => ['h4 a', '.body p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Egypt Independent Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.egyptindependent.com/',
                'target_elements_css_selectors' => ['h4 a', '.body p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Mail & Guardian South Africa Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://mg.co.za/',
                'target_elements_css_selectors' => ['h4 a', '.body p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'African Business Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://african.business/',
                'target_elements_css_selectors' => ['h4 a', '.body p'],
                'rate_limit_ms' => 2000,
            ],

            // GLOBAL NEWS SOURCES
            [
                'name' => 'BBC News Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.bbc.com/news',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'The Verge Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.theverge.com/',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'CNN Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://edition.cnn.com/',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Wired Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.wired.com/',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'NY Times Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.nytimes.com/',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Forbes Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.forbes.com/',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Business Insider Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.businessinsider.com/',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Quartz Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://qz.com/',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Financial Times Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.ft.com/',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'The Economist Web Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.economist.com/',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'BBC World News Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.bbc.com/news/world',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'CNN International Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://edition.cnn.com/',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Al Jazeera English Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.aljazeera.com/',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Deutsche Welle English Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.dw.com/en/',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Guardian International Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.theguardian.com/international',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Associated Press News Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://apnews.com/',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'New York Times International Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.nytimes.com/section/world',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Financial Times Global Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.ft.com/',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Economist Global Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.economist.com/',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'TIME Magazine Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://time.com/',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
            [
                'name' => 'Newsweek International Scraper',
                'type' => 'web_scrape',
                'base_url' => 'https://www.newsweek.com/',
                'target_elements_css_selectors' => ['h3 a', '.story-body__inner p'],
                'rate_limit_ms' => 2000,
            ],
        ];

        foreach ($enhancedSources as $sourceData) {
            $this->createEnhancedSource($sourceData, $services->random());
        }
    }

    /**
     * Create source from URL (from sources.yaml)
     */
    private function createSourceFromUrl(string $url, Service $service): void
    {
        $normalizedUrl = $this->normalizeUrl($url);
        $domain = $this->extractDomain($url);
        $name = $this->generateSourceName($domain);
        $sourceConfig = $this->getSourceConfiguration($domain, $normalizedUrl);

        Source::firstOrCreate(
            ['name' => $name],
            array_merge([
                'id' => (string) Str::uuid(),
                'name' => $name,
                'base_url' => $normalizedUrl,
                'service_id' => $service->id,
                'is_active' => true,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ], $sourceConfig)
        );

        $this->command->info("Created/Updated Port Douala source: {$name}");
    }

    /**
     * Create enhanced source
     */
    private function createEnhancedSource(array $sourceData, Service $service): void
    {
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
        $sourceData['service_id'] = $service->id;
        $sourceData['created_at'] = Carbon::now();
        $sourceData['updated_at'] = Carbon::now();
        $sourceData['target_elements_css_selectors'] = json_encode($sourceData['target_elements_css_selectors']);

        Source::firstOrCreate(
            ['name' => $sourceData['name']],
            $sourceData
        );

        $this->command->info("Created/Updated enhanced source: {$sourceData['name']}");
    }

    /**
     * Normalize URL format
     */
    private function normalizeUrl(string $url): string
    {
        if (!str_starts_with($url, 'http://') && !str_starts_with($url, 'https://')) {
            $url = 'https://' . $url;
        }
        return $url;
    }

    /**
     * Extract domain from URL
     */
    private function extractDomain(string $url): string
    {
        $parsed = parse_url($this->normalizeUrl($url));
        return $parsed['host'] ?? $url;
    }

    /**
     * Generate a readable source name from domain
     */
    private function generateSourceName(string $domain): string
    {
        $name = str_replace(['www.', '.com', '.cm', '.fr', '.net', '.org', '.tv', '.es'], '', $domain);
        return ucwords(str_replace(['-', '_'], ' ', $name)) . ' Web Scraper';
    }

    /**
     * Get source configuration based on domain
     */
    private function getSourceConfiguration(string $domain, string $url): array
    {
        $defaultConfig = [
            'type' => 'web_scrape',
            'endpoint_path' => null,
            'api_key' => null,
            'auth_header' => null,
            'max_results_per_source' => 50,
            'enable_javascript_rendering' => false,
            'target_elements_css_selectors' => json_encode(['h1', 'h2', 'h3', 'p', 'article', '.content', '.post', '.news-item']),
            'user_agent_pool' => null,
            'proxy_config' => null,
            'crawl_depth_links' => 2,
            'include_url_patterns' => null,
            'exclude_url_patterns' => null,
            'rate_limit_ms' => 3000,
            'timeout_seconds' => 30,
        ];

        $specialConfigs = [
            'pak.cm' => [
                'target_elements_css_selectors' => json_encode(['h1', 'h2', '.content', '.news', '.article']),
                'rate_limit_ms' => 5000,
            ],
            'lemonde.fr' => [
                'target_elements_css_selectors' => json_encode(['h1.article__title', '.article__content', '.article__paragraph']),
                'rate_limit_ms' => 2000,
            ],
            'africaintelligence.fr' => [
                'target_elements_css_selectors' => json_encode(['h1', '.article-content', '.news-content']),
                'rate_limit_ms' => 3000,
            ],
            'cameroon-tribune.cm' => [
                'target_elements_css_selectors' => json_encode(['h1', '.article-title', '.article-content', '.news-content']),
                'rate_limit_ms' => 4000,
            ],
            'businessincameroon.com' => [
                'target_elements_css_selectors' => json_encode(['h1', '.post-title', '.post-content', '.article-content']),
                'rate_limit_ms' => 3000,
            ],
            'togo-port.net' => [
                'target_elements_css_selectors' => json_encode(['h1', 'h2', '.content', '.news', '.port-news']),
                'rate_limit_ms' => 4000,
            ],
            'searates.com' => [
                'target_elements_css_selectors' => json_encode(['h1', '.news-title', '.news-content', '.shipping-news']),
                'rate_limit_ms' => 3000,
            ],
            'unctad.org' => [
                'target_elements_css_selectors' => json_encode(['h1', '.content', '.news-item', '.publication']),
                'rate_limit_ms' => 5000,
            ],
            'aivp.org' => [
                'target_elements_css_selectors' => json_encode(['h1', '.article-title', '.article-content', '.port-news']),
                'rate_limit_ms' => 3000,
            ],
        ];

        foreach ($specialConfigs as $specialDomain => $config) {
            if (str_contains($domain, $specialDomain)) {
                return array_merge($defaultConfig, $config);
            }
        }

        return $defaultConfig;
    }
}
