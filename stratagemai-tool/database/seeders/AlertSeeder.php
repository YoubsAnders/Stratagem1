<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Alert;
use App\Models\User;
use App\Models\CapturedInformation;
use App\Models\Keyword;
use App\Models\Competitor;

class AlertSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();
        $capturedInformation = CapturedInformation::all();
        $keywords = Keyword::all();
        $competitors = Competitor::all();

        if ($users->isEmpty() || $capturedInformation->isEmpty()) {
            $this->command->warn('Users and Captured Information must be seeded first!');
            return;
        }

        $alertTypes = [
            'sentiment_change',
            'volume_spike',
            'keyword_trending',
            'competitor_mention',
            'negative_sentiment',
            'new_product_launch',
            'executive_change',
            'financial_news',
            'partnership_announcement',
            'security_incident',
            'market_movement',
            'regulatory_change',
        ];

        $priorities = ['low', 'medium', 'high', 'critical'];

        // Create specific alerts for demonstration
        $specificAlerts = [
            [
                'alert_type' => 'sentiment_change',
                'title' => 'Negative Sentiment Spike for "artificial intelligence"',
                'message' => 'The sentiment for keyword "artificial intelligence" has dropped by 25% in the last 24 hours due to concerns about AI safety and regulation.',
                'priority' => 'high',
                'is_read' => false,
                'alert_data' => [
                    'sentiment_change' => -0.25,
                    'time_period' => '24 hours',
                    'mention_count' => 47,
                    'sources' => ['TechCrunch', 'The Verge', 'Wired'],
                ],
            ],
            [
                'alert_type' => 'competitor_mention',
                'title' => 'OpenAI mentioned in 15 new articles',
                'message' => 'OpenAI has been mentioned in 15 new articles today, with mostly positive coverage about their latest GPT-4 Turbo release.',
                'priority' => 'medium',
                'is_read' => false,
                'alert_data' => [
                    'mention_count' => 15,
                    'sentiment_average' => 0.82,
                    'top_sources' => ['TechCrunch', 'The Verge', 'Ars Technica'],
                ],
            ],
            [
                'alert_type' => 'volume_spike',
                'title' => 'Keywords Volume Spike: "cybersecurity"',
                'message' => 'The keyword "cybersecurity" has seen a 150% increase in mentions over the past week, likely due to recent security incidents.',
                'priority' => 'high',
                'is_read' => true,
                'alert_data' => [
                    'volume_increase' => 150,
                    'time_period' => '7 days',
                    'baseline_volume' => 20,
                    'current_volume' => 50,
                ],
            ],
            [
                'alert_type' => 'new_product_launch',
                'title' => 'Tesla announces new battery technology',
                'message' => 'Tesla has announced breakthrough battery technology with 500-mile range, potentially disrupting the EV market.',
                'priority' => 'critical',
                'is_read' => false,
                'alert_data' => [
                    'product_name' => '4680 Battery Cells',
                    'key_features' => ['500-mile range', 'ultra-fast charging', 'cost reduction'],
                    'launch_timeline' => 'Q2 2024',
                ],
            ],
            [
                'alert_type' => 'security_incident',
                'title' => 'Critical Zero-Day Vulnerability Discovered',
                'message' => 'Palo Alto Networks has discovered a critical zero-day vulnerability in popular VPN software affecting thousands of organizations.',
                'priority' => 'critical',
                'is_read' => false,
                'alert_data' => [
                    'vulnerability_type' => 'zero-day',
                    'affected_software' => 'VPN Software',
                    'severity' => 'Critical',
                    'patch_available' => true,
                ],
            ],
            [
                'alert_type' => 'financial_news',
                'title' => 'Stripe Processes $1 Trillion in Payments',
                'message' => 'Stripe has achieved a major milestone by processing over $1 trillion in payment volume, expanding to 5 new markets.',
                'priority' => 'medium',
                'is_read' => true,
                'alert_data' => [
                    'milestone' => '$1 trillion',
                    'metric' => 'payment volume',
                    'expansion_markets' => ['Southeast Asia', 'Latin America'],
                ],
            ],
            [
                'alert_type' => 'partnership_announcement',
                'title' => 'Microsoft-OpenAI Partnership Expansion',
                'message' => 'Microsoft and OpenAI have announced an expanded partnership to integrate AI capabilities across Microsoft\'s enterprise suite.',
                'priority' => 'high',
                'is_read' => false,
                'alert_data' => [
                    'partners' => ['Microsoft', 'OpenAI'],
                    'focus_areas' => ['Enterprise AI', 'Productivity Tools', 'Cloud Services'],
                    'expected_impact' => 'Increased AI adoption in enterprise',
                ],
            ],
            [
                'alert_type' => 'market_movement',
                'title' => 'Healthcare Tech Stocks Surge',
                'message' => 'Healthcare technology stocks are experiencing significant gains following positive earnings reports from Teladoc and other telehealth companies.',
                'priority' => 'medium',
                'is_read' => true,
                'alert_data' => [
                    'sector' => 'Healthcare Technology',
                    'movement' => 'up',
                    'percentage' => 12.5,
                    'key_stocks' => ['Teladoc', 'Veracyte', 'Dexcom'],
                ],
            ],
            [
                'alert_type' => 'regulatory_change',
                'title' => 'New AI Regulations Proposed',
                'message' => 'The European Union has proposed new regulations for AI systems, which could impact how companies deploy AI technologies.',
                'priority' => 'high',
                'is_read' => false,
                'alert_data' => [
                    'region' => 'European Union',
                    'regulation_type' => 'AI Act',
                    'key_requirements' => ['Risk Assessment', 'Transparency', 'Human Oversight'],
                    'effective_date' => '2024-12-01',
                ],
            ],
            [
                'alert_type' => 'keyword_trending',
                'title' => 'Trending: "quantum computing"',
                'message' => 'The keyword "quantum computing" is trending with a 200% increase in mentions following AWS quantum computing announcements.',
                'priority' => 'medium',
                'is_read' => false,
                'alert_data' => [
                    'trend_increase' => 200,
                    'trigger_event' => 'AWS Braket Update',
                    'related_keywords' => ['quantum algorithms', 'quantum hardware', 'quantum software'],
                ],
            ],
        ];

        // Create specific alerts
        foreach ($specificAlerts as $alertData) {
            $user = $users->random();
            $capturedInfo = $capturedInformation->random();
            $keyword = $keywords->isNotEmpty() ? $keywords->random() : null;
            $competitor = $competitors->isNotEmpty() ? $competitors->random() : null;

            Alert::create([
                'user_id' => $user->id,
                'captured_information_id' => $capturedInfo->id,
                'keyword_id' => $keyword?->id,
                'competitor_id' => $competitor?->id,
                'alert_type' => $alertData['alert_type'],
                'title' => $alertData['title'],
                'message' => $alertData['message'],
                'alert_data' => json_encode($alertData['alert_data']),
                'priority' => $alertData['priority'],
                'is_read' => $alertData['is_read'],
                'read_at' => $alertData['is_read'] ? now()->subHours(rand(1, 48)) : null,
                'channels_sent' => json_encode(['email', 'in_app']),
                'created_at' => now()->subHours(rand(1, 72)),
            ]);
        }

        // Create additional random alerts
        $this->createRandomAlerts($users, $capturedInformation, $keywords, $competitors, 50);

        $this->command->info('Alerts created successfully!');
    }

    private function createRandomAlerts($users, $capturedInformation, $keywords, $competitors, $count)
    {
        $alertTypes = [
            'sentiment_change',
            'volume_spike',
            'keyword_trending',
            'competitor_mention',
            'negative_sentiment',
            'new_product_launch',
            'executive_change',
            'financial_news',
            'partnership_announcement',
            'security_incident',
            'market_movement',
            'regulatory_change',
        ];

        $priorities = ['low', 'medium', 'high', 'critical'];

        $alertTitles = [
            'New mention detected',
            'Sentiment change alert',
            'Volume spike detected',
            'Trending keyword alert',
            'Competitor activity',
            'Market movement alert',
            'Security incident reported',
            'Financial news update',
            'Partnership announcement',
            'Product launch detected',
            'Executive change reported',
            'Regulatory update',
        ];

        $alertMessages = [
            'A new mention has been detected in your monitored content.',
            'Sentiment has changed significantly for your tracked keywords.',
            'A volume spike has been detected in your monitored topics.',
            'One of your keywords is trending in the news.',
            'Your competitor has been mentioned in recent articles.',
            'Significant market movement detected in your sector.',
            'A security incident has been reported by your monitored sources.',
            'Financial news has been published about your tracked companies.',
            'A partnership announcement has been made by your competitors.',
            'A new product launch has been detected.',
            'An executive change has been reported at a tracked company.',
            'New regulations have been announced that may affect your industry.',
        ];

        for ($i = 0; $i < $count; $i++) {
            $user = $users->random();
            $capturedInfo = $capturedInformation->random();
            $keyword = $keywords->isNotEmpty() && rand(0, 1) ? $keywords->random() : null;
            $competitor = $competitors->isNotEmpty() && rand(0, 1) ? $competitors->random() : null;
            $isRead = (bool) rand(0, 1);

            Alert::create([
                'user_id' => $user->id,
                'captured_information_id' => $capturedInfo->id,
                'keyword_id' => $keyword?->id,
                'competitor_id' => $competitor?->id,
                'alert_type' => $alertTypes[array_rand($alertTypes)],
                'title' => $alertTitles[array_rand($alertTitles)],
                'message' => $alertMessages[array_rand($alertMessages)],
                'alert_data' => json_encode([
                    'metric_change' => rand(-50, 100),
                    'time_period' => collect(['1 hour', '6 hours', '24 hours', '7 days'])->random(),
                    'confidence' => rand(70, 95),
                ]),
                'priority' => $priorities[array_rand($priorities)],
                'is_read' => $isRead,
                'read_at' => $isRead ? now()->subHours(rand(1, 168)) : null,
                'channels_sent' => json_encode(['email', 'in_app']),
                'created_at' => now()->subHours(rand(1, 336)), // Up to 2 weeks ago
            ]);
        }
    }
}
