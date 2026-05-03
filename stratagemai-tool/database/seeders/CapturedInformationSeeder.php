<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CapturedInformation; 
use App\Models\Keyword;             
use App\Models\Competitor;          
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CapturedInformationSeeder extends Seeder
{
    private function getRandomGeographicFocus(): array
    {
        // List of valid country/region names from countries.csv
        $validNames = [
            'Africa','Antarctica','Asia','Europe','North America','Oceania','South America','Global',
            'Andorra','United Arab Emirates','Afghanistan','Antigua and Barbuda','Anguilla','Albania','Armenia','Netherlands Antilles','Angola','Antarctica','Argentina','American Samoa','Austria','Australia','Aruba','Azerbaijan','Bosnia and Herzegovina','Barbados','Bangladesh','Belgium','Burkina Faso','Bulgaria','Bahrain','Burundi','Benin','Bermuda','Brunei','Bolivia','Brazil','Bahamas','Bhutan','Bouvet Island','Botswana','Belarus','Belize','Canada','Cocos [Keeling] Islands','Congo [DRC]','Central African Republic','Congo [Republic]','Switzerland','Côte d\'Ivoire','Cook Islands','Chile','Cameroon','China','Colombia','Costa Rica','Cuba','Cape Verde','Christmas Island','Cyprus','Czech Republic','Germany','Djibouti','Denmark','Dominica','Dominican Republic','Algeria','Ecuador','Estonia','Egypt','Western Sahara','Eritrea','Spain','Ethiopia','Finland','Fiji','Falkland Islands [Islas Malvinas]','Micronesia','Faroe Islands','France','Gabon','United Kingdom','Grenada','Georgia','French Guiana','Guernsey','Ghana','Gibraltar','Greenland','Gambia','Guinea','Guadeloupe','Equatorial Guinea','Greece','South Georgia and the South Sandwich Islands','Guatemala','Guam','Guinea-Bissau','Guyana','Gaza Strip','Hong Kong','Heard Island and McDonald Islands','Honduras','Croatia','Haiti','Hungary','Indonesia','Ireland','Israel','Isle of Man','India','British Indian Ocean Territory','Iraq','Iran','Iceland','Italy','Jersey','Jamaica','Jordan','Japan','Kenya','Kyrgyzstan','Cambodia','Kiribati','Comoros','Saint Kitts and Nevis','North Korea','South Korea','Kuwait','Cayman Islands','Kazakhstan','Laos','Lebanon','Saint Lucia','Liechtenstein','Sri Lanka','Liberia','Lesotho','Lithuania','Luxembourg','Latvia','Libya','Morocco','Monaco','Moldova','Montenegro','Madagascar','Marshall Islands','Macedonia [FYROM]','Mali','Myanmar [Burma]','Mongolia','Macau','Northern Mariana Islands','Martinique','Mauritania','Montserrat','Malta','Mauritius','Maldives','Malawi','Mexico','Malaysia','Mozambique','Namibia','New Caledonia','Niger','Norfolk Island','Nigeria','Nicaragua','Netherlands','Norway','Nepal','Nauru','Niue','New Zealand','Oman','Panama','Peru','French Polynesia','Papua New Guinea','Philippines','Pakistan','Poland','Saint Pierre and Miquelon','Pitcairn Islands','Puerto Rico','Palestinian Territories','Portugal','Palau','Paraguay','Qatar','Réunion','Romania','Serbia','Russia','Rwanda','Saudi Arabia','Solomon Islands','Seychelles','Sudan','Sweden','Singapore','Saint Helena','Slovenia','Svalbard and Jan Mayen','Slovakia','Sierra Leone','San Marino','Senegal','Somalia','Suriname','São Tomé and Príncipe','El Salvador','Syria','Swaziland','Turks and Caicos Islands','Chad','French Southern Territories','Togo','Thailand','Tajikistan','Tokelau','Timor-Leste','Turkmenistan','Tunisia','Tonga','Turkey','Trinidad and Tobago','Tuvalu','Taiwan','Tanzania','Ukraine','Uganda','U.S. Minor Outlying Islands','United States','Uruguay','Uzbekistan','Vatican City','Saint Vincent and the Grenadines','Venezuela','British Virgin Islands','U.S. Virgin Islands','Vietnam','Vanuatu','Wallis and Futuna','Samoa','Kosovo','Yemen','Mayotte','South Africa','Zambia','Zimbabwe'
        ];
        // Select 1-3 random valid names for geographic focus
        $count = rand(1, 3);
        $keys = array_rand($validNames, $count);
        if (!is_array($keys)) $keys = [$keys];
        $focus = array_map(function($idx) use ($validNames) {
            return $validNames[$idx];
        }, $keys);
        return $focus;
    }
    const BATCH_SIZE = 2500;
    const TOTAL_RECORDS = 10000; // Original was 5 million, changed to 50,000 for faster seeding during development/testing

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Fetch only the necessary columns (id and service_id) to reduce memory footprint.
        // This avoids loading entire Eloquent models into memory if Keyword/Competitor tables are large.
        $keywords = Keyword::select('id', 'service_id')->get();
        $competitors = Competitor::select('id', 'service_id')->get();

        if ($keywords->isEmpty() || $competitors->isEmpty()) {
            $this->command->warn('Keywords and Competitors must be seeded first! Skipping CapturedInformation seeding.');
            return;
        }

        // Disable query log for performance during bulk inserts
        DB::disableQueryLog();

        $this->command->info("Starting creation of " . self::TOTAL_RECORDS . " records...");

        $recordsCreated = 0;
        $now = now();

        while ($recordsCreated < self::TOTAL_RECORDS) {
            $batchCount = min(self::BATCH_SIZE, self::TOTAL_RECORDS - $recordsCreated);
            $batchData = [];

            for ($i = 0; $i < $batchCount; $i++) {
                $batchData[] = $this->generateRandomRecord($keywords, $competitors, $now);
            }

            // Insert the batch data into the 'captured_information' table
            DB::table('captured_information')->insert($batchData);

            // Explicitly unset the batch data to free up memory after each insert
            unset($batchData);

            $recordsCreated += $batchCount;
            $this->command->info("Inserted $recordsCreated / " . self::TOTAL_RECORDS);
        }

        $this->command->info('Finished inserting ' . self::TOTAL_RECORDS . ' records.');
    }

    /**
     * Generates a single random record for the captured_information table.
     *
     * @param \Illuminate\Database\Eloquent\Collection $keywords
     * @param \Illuminate\Database\Eloquent\Collection $competitors
     * @param \Carbon\Carbon $now
     * @return array
     */
    private function generateRandomRecord($keywords, $competitors, Carbon $now): array
    {
        $sentiment = ['positive', 'neutral', 'negative'][rand(0, 2)];
        $sentimentScore = match ($sentiment) {
            'positive' => round(rand(300, 1000) / 1000, 4), // Scores between 0.3 and 1.0
            'negative' => round(rand(-1000, -300) / 1000, 4), // Scores between -1.0 and -0.3
            'neutral' => round(rand(-200, 200) / 1000, 4),   // Scores between -0.2 and 0.2
        };

        $monitorable = null;
        $monitorableType = null;
        $serviceId = null;

        $useKeyword = rand(0, 1); // Randomly decide to use keyword or competitor
        if ($useKeyword && !$keywords->isEmpty()) {
            $monitorable = $keywords->random();
            $monitorableType = Keyword::class;
        } elseif (!$competitors->isEmpty()) { // If not using keyword or keywords are empty, try competitor
            $monitorable = $competitors->random();
            $monitorableType = Competitor::class;
        } else {
            // Fallback if both are empty (though checked at start of run method)
            // This case should ideally not be hit if the initial check is robust.
            // For safety, assign a default or throw an error if this state is truly unexpected.
            // For now, we'll assign a random keyword if it exists, otherwise it will be null,
            // which might cause foreign key issues if service_id is not nullable.
            if (!$keywords->isEmpty()) {
                $monitorable = $keywords->random();
                $monitorableType = Keyword::class;
            }
        }

        // Ensure monitorable is not null before accessing properties
        if ($monitorable) {
            $serviceId = $monitorable->service_id;
        } else {
            // If no monitorable is selected (e.g., both Keyword and Competitor collections were empty),
            // you might need to handle the service_id differently, perhaps by making it truly nullable
            // in the database or ensuring that a service_id is always available.
            // For now, it will be null if no monitorable is found.
            $serviceId = null;
        }


        $datePublished = $now->copy()->subDays(rand(1, 90))->subHours(rand(0, 23))->subMinutes(rand(0, 59));
        $dateCaptured = $now->copy()->subDays(rand(0, 30))->subHours(rand(0, 23))->subMinutes(rand(0, 59));

        // Port activities context
        $portEntities = [
            ['name' => 'Port Autonome de Douala', 'type' => 'port'],
            ['name' => 'Kribi Deep Sea Port', 'type' => 'port'],
            ['name' => 'Douala Maritime Authority', 'type' => 'authority'],
            ['name' => 'Terminal à Conteneurs', 'type' => 'terminal'],
            ['name' => 'CEMAC', 'type' => 'region'],
            // Additional entities
            ['name' => 'Cameroon Customs', 'type' => 'customs'],
            ['name' => 'Cameroon National Shippers Council', 'type' => 'council'],
            ['name' => 'APMT Terminals Douala', 'type' => 'terminal_operator'],
            ['name' => 'Bolloré Logistics', 'type' => 'logistics_firm'],
            ['name' => 'Maersk Line', 'type' => 'shipping_company'],
            ['name' => 'MSC Mediterranean Shipping Company', 'type' => 'shipping_company'],
            ['name' => 'CMA CGM', 'type' => 'shipping_company'],
            ['name' => 'Douala Port Security', 'type' => 'security'],
            ['name' => 'Kribi Port Expansion Project', 'type' => 'infrastructure_project'],
            ['name' => 'Cameroon Ministry of Transport', 'type' => 'government'],
            ['name' => 'African Development Bank', 'type' => 'financier'],
            ['name' => 'World Bank', 'type' => 'financier'],
            ['name' => 'Cameroon Shipowners Association', 'type' => 'association'],
            ['name' => 'Douala Container Terminal', 'type' => 'terminal'],
            ['name' => 'Kribi Logistics Hub', 'type' => 'logistics_hub'],
            ['name' => 'Bangui River Port', 'type' => 'port'],
            ['name' => 'Cameroon Maritime Police', 'type' => 'security'],
            ['name' => 'Cameroon Importers Union', 'type' => 'association'],
            ['name' => 'Cameroon Exporters Federation', 'type' => 'association'],
            ['name' => 'Central African Shipping Company', 'type' => 'shipping_company'],
            ['name' => 'Kribi Port Authority', 'type' => 'authority'],
            ['name' => 'Douala Port Modernization Taskforce', 'type' => 'taskforce'],
        ];
        $portTags = [
            'port activities', 'maritime traffic', 'port infrastructure', 'regulations', 'modernization',
            'investments', 'economic impact', 'container terminal', 'customs', 'trade facilitation',
            'Cameroon', 'Douala', 'Kribi', 'CEMAC', 'Bangui', 'logistics', 'shipping', 'import', 'export',
            'web_scrape', 'news_api', 'rss_feed', 'social_media_api', 'api_integration',
            'Twitter', 'Facebook', 'YouTube', 'Reddit', 'Telegram', 'WhatsApp', 'Discord',
            'BBC', 'Reuters', 'CNN', 'Al Jazeera', 'Guardian', 'New York Times', 'Business in Cameroon'
        ];
        $portSources = [
            // Web Scrape
            'Cameroon Tribune Web Scraper',
            'CameroonWeb News Scraper',
            'Journal du Cameroun Web Scraper',
            'Business in Cameroon Scraper',
            'Investir au Cameroun Scraper',
            'Gabonreview Web Scraper',
            // News API
            'NewsAPI Everything Endpoint',
            'Guardian API Scraper',
            'New York Times API Scraper',
            'Alpha Vantage News Sentiment API',
            // RSS Feed
            'Google News Port Autonome Douala RSS',
            'BBC Africa RSS',
            'Reuters World News RSS',
            'CNN RSS Feed',
            'Al Jazeera RSS Feed',
            // Social Media API
            'Twitter API v2 Scraper',
            'Facebook Graph API Scraper',
            'Instagram Graph API Scraper',
            'LinkedIn API v2 Scraper',
            'YouTube Data API Scraper',
            'Reddit API Scraper',
            'Telegram Bot API Scraper',
            'WhatsApp Business API Scraper',
            'Discord Bot API Scraper',
            // Port/Maritime Specific
            'Port Autonome de Douala Official Website',
            'Douala Port Authority News',
            'Kribi Port News',
            'Cameroon Maritime News',
            'CEMAC Regional Maritime',
            'African Maritime Business'
        ];
        $portLinks = [
            'https://www.pad-douala.org/',
            'https://news.google.com/rss/search?q="Port+Autonome+de+Douala"',
            'https://news.google.com/rss/search?q="port+de+Kribi"',
            'https://news.google.com/rss/search?q="maritime+traffic+Douala"',
            'https://news.google.com/rss/search?q="container+terminal+Douala"',
        ];
        return [
            'id' => Str::uuid(),
            'summary' => $this->generatePortSummary(),
            'source' => $portSources[array_rand($portSources)],
            'link_to_source' => $portLinks[array_rand($portLinks)],
            'date_published' => $datePublished,
            'date_captured' => $dateCaptured,
            'monitorable_type' => $monitorableType,
            'monitorable_id' => $monitorable ? $monitorable->id : null,
            'service_id' => $serviceId,
            'sentiment' => $sentiment,
            'sentiment_score' => $sentimentScore,
            'key_entities' => json_encode(
                (function() use ($portEntities) {
                    $count = rand(2, 4);
                    $keys = array_rand($portEntities, $count);
                    if (!is_array($keys)) $keys = [$keys];
                    return array_map(function($idx) use ($portEntities) {
                        $entity = $portEntities[$idx];
                        return is_array($entity) && isset($entity['name']) ? $entity['name'] : $entity;
                    }, $keys);
                })()
            ),
            'topic_tags' => json_encode(array_slice($portTags, 0, rand(4, 8))),
            'geographic_focus' => json_encode($this->getRandomGeographicFocus()),
            'language' => 'en',
            'content_type' => $this->getRandomPortContentType(),
            'original_content_excerpt' => $this->generatePortExcerpt(),
            'crawl_metadata' => json_encode([
                'crawl_time' => $dateCaptured->toISOString(),
                'user_agent' => 'StratagemAI Crawler 1.0',
                'status_code' => 200,
                'content_length' => rand(500, 2000),
                'engagement' => rand(50, 800),
                'relevance_score' => rand(60, 100) / 100,
            ]),
            'is_processed' => (bool) rand(0, 1),
            'created_at' => $now,
            'updated_at' => $now,
            'full_content' => Str::random(500),
            'content_hash' => hash('sha256', Str::random(32)),
        ];
    }

    // Port-specific helper methods
    private function generatePortSummary(): string
    {
        $templates = [
            'Port Autonome de Douala reports {activity} in {month}',
            'Douala Port sees {trend} in {metric} for {year}',
            'Kribi Deep Sea Port announces {development} project',
            'CEMAC region maritime traffic {change} in {quarter}',
            'Customs regulations updated for {port} operations',
            'Modernization efforts at {port} lead to {result}',
            'Investments in {port} infrastructure reach {amount}',
            'Container terminal at {port} achieves {milestone}',
            'Trade facilitation measures improve {aspect} at {port}',
        ];
        $template = $templates[array_rand($templates)];
        $replacements = [
            '{activity}' => ['record cargo throughput', 'new shipping line arrivals', 'expanded logistics operations', 'increased vessel traffic'],
            '{month}' => ['August', 'September', 'October', 'July'],
            '{trend}' => ['growth', 'decline', 'stability', 'volatility'],
            '{metric}' => ['container volume', 'maritime traffic', 'import/export activity', 'port revenue'],
            '{year}' => ['2024', '2025', '2023'],
            '{development}' => ['infrastructure', 'digitalization', 'security', 'expansion'],
            '{change}' => ['rises', 'falls', 'remains stable', 'fluctuates'],
            '{quarter}' => ['Q1', 'Q2', 'Q3', 'Q4'],
            '{port}' => ['Douala', 'Kribi', 'Bangui'],
            '{result}' => ['faster turnaround times', 'reduced congestion', 'higher efficiency'],
            '{amount}' => ['$10M', '$25M', '$50M', '€20M'],
            '{milestone}' => ['ISO certification', 'record throughput', 'automation rollout'],
            '{aspect}' => ['customs clearance', 'cargo handling', 'security checks'],
        ];
        foreach ($replacements as $placeholder => $options) {
            if (strpos($template, $placeholder) !== false) {
                $template = str_replace($placeholder, $options[array_rand($options)], $template);
            }
        }
        return $template;
    }

    private function getRandomPortContentType(): string
    {
        $types = [
            'news_article', 'blog_post', 'social_media', 'press_release', 'forum_post', 'website_page', 'video', 'podcast', 'other'
        ];
        return $types[array_rand($types)];
    }

    private function generatePortExcerpt(): string
    {
        $excerpts = [
            'Port activities in Douala show significant growth in cargo throughput this month.',
            'Kribi Deep Sea Port launches new modernization project to improve efficiency.',
            'CEMAC region sees increased maritime traffic and trade facilitation.',
            'Customs regulations updated for port operations in Cameroon.',
            'Container terminal at Douala achieves record milestone in automation.',
            'Douala Port implements new digital tracking system for shipments.',
            'Kribi Port expands container storage capacity to meet rising demand.',
            'Bangui river port sees increased barge traffic for regional trade.',
            'Port Autonome de Douala partners with logistics firms for faster cargo handling.',
            'CEMAC launches joint maritime security initiative for safer shipping lanes.',
        ];
        return $excerpts[array_rand($excerpts)];
    }
}
