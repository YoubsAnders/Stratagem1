<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\User; // Import User model
use App\Models\AlertCondition; // Import AlertCondition model
use App\Models\Service;

class AlertConditionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $services = Service::all();
        
        if ($services->isEmpty()) {
            $this->command->warn('Services must be seeded first!');
            return;
        }
        
        // Ensure a user exists for created_by
        $user = User::first();
        if (!$user) {
            $user = User::create([
                'name' => 'Seeder User',
                'email' => 'seeder@example.com',
                'password' => bcrypt('password'),
                'is_active' => true,
                'receives_alerts' => true,
            ]);
        }

        // All conditions seeded here are general, meant to be associated with multiple entities.
        // Entity-specific conditions will be created via the Livewire UI or other processes.
        $conditions = [
            [
                'name' => 'Negative Sentiment Alert',
                'description' => 'Triggers when negative sentiment is detected in mentions.',
                'condition_type' => 'sentiment',
                'condition_parameters' => json_encode([
                    'sentiment_threshold' => -0.5,
                    'confidence_threshold' => 0.8,
                    'sources' => ['twitter', 'facebook', 'instagram']
                ]),
                'is_active' => true,
                'severity' => 'high',
                'threshold_type' => 'sentiment_score',
                'threshold_value' => -0.5,
                'time_window_minutes' => 60,
                'must_match_all' => false,
                'custom_message_template' => 'Negative sentiment detected: {sentiment_score} in {source}',
                'cooldown_minutes' => 30,
                'created_by' => $user->id,
                // Removed monitorable_type and monitorable_id as they are no longer on this table
            ],
            [
                'name' => 'Brand Mention Spike',
                'description' => 'Alerts when brand mentions exceed normal volume.',
                'condition_type' => 'keyword',
                'condition_parameters' => json_encode([
                    'keywords' => ['brand name', 'company name'],
                    'match_type' => 'exact',
                    'case_sensitive' => false,
                    'sources' => ['news', 'social_media', 'forums']
                ]),
                'is_active' => true,
                'severity' => 'medium',
                'threshold_type' => 'occurrence',
                'threshold_value' => 50,
                'time_window_minutes' => 120,
                'must_match_all' => false,
                'custom_message_template' => 'Brand mention spike detected: {count} mentions in {time_window} minutes',
                'cooldown_minutes' => 60,
                'created_by' => $user->id,
            ],
            [
                'name' => 'Crisis Management Alert',
                'description' => 'High-priority alert for crisis-related topics.',
                'condition_type' => 'topic',
                'condition_parameters' => json_encode([
                    'topics' => ['crisis', 'scandal', 'lawsuit', 'controversy'],
                    'confidence_threshold' => 0.7,
                    'language' => 'en',
                    'include_sentiment' => true
                ]),
                'is_active' => true,
                'severity' => 'critical',
                'threshold_type' => 'occurrence',
                'threshold_value' => 5,
                'time_window_minutes' => 30,
                'must_match_all' => false,
                'custom_message_template' => 'CRISIS ALERT: {topic} detected with {confidence}% confidence',
                'cooldown_minutes' => 15,
                'created_by' => $user->id,
            ],
            [
                'name' => 'Competitor Entity Tracking',
                'description' => 'Monitors mentions of key competitors.',
                'condition_type' => 'entity',
                'condition_parameters' => json_encode([
                    'entities' => [
                        ['name' => 'Competitor A', 'type' => 'organization'],
                        ['name' => 'Competitor B', 'type' => 'organization'],
                        ['name' => 'CEO Name', 'type' => 'person']
                    ],
                    'entity_confidence' => 0.8,
                    'context_keywords' => ['partnership', 'acquisition', 'launch']
                ]),
                'is_active' => true,
                'severity' => 'low',
                'threshold_type' => 'count',
                'threshold_value' => 10,
                'time_window_minutes' => 240,
                'must_match_all' => false,
                'custom_message_template' => 'Competitor mention: {entity} in context of {context}',
                'cooldown_minutes' => 120,
                'created_by' => $user->id,
            ],
            [
                'name' => 'Multi-Condition Risk Alert',
                'description' => 'Complex alert combining multiple conditions.',
                'condition_type' => 'combination',
                'condition_parameters' => json_encode([
                    'conditions' => [
                        [
                            'type' => 'sentiment',
                            'parameters' => ['sentiment_threshold' => -0.3]
                        ],
                        [
                            'type' => 'keyword',
                            'parameters' => ['keywords' => ['product recall', 'safety issue']]
                        ],
                        [
                            'type' => 'entity',
                            'parameters' => ['entities' => [['name' => 'Brand Name', 'type' => 'organization']]]
                        ]
                    ],
                    'logic_operator' => 'AND'
                ]),
                'is_active' => true,
                'severity' => 'critical',
                'threshold_type' => 'occurrence',
                'threshold_value' => 3,
                'time_window_minutes' => 60,
                'must_match_all' => true,
                'custom_message_template' => 'CRITICAL: Multi-condition alert triggered - {conditions_met}',
                'cooldown_minutes' => 45,
                'created_by' => $user->id,
            ],
            [
                'name' => 'Source Metadata Filter',
                'description' => 'Filters based on source metadata and engagement.',
                'condition_type' => 'metadata',
                'condition_parameters' => json_encode([
                    'source_type' => 'social_media',
                    'engagement_threshold' => 1000,
                    'follower_count_min' => 10000,
                    'verified_accounts_only' => true,
                    'location_filter' => ['US', 'UK', 'CA']
                ]),
                'is_active' => true,
                'severity' => 'medium',
                'threshold_type' => 'percentage',
                'threshold_value' => 75.0,
                'time_window_minutes' => 180,
                'must_match_all' => false,
                'custom_message_template' => 'High-engagement mention from verified source: {source_handle}',
                'cooldown_minutes' => 90,
                'created_by' => $user->id,
            ],
            [
                'name' => 'Product Launch Monitoring',
                'description' => 'Tracks mentions during product launch campaigns.',
                'condition_type' => 'keyword',
                'condition_parameters' => json_encode([
                    'keywords' => ['new product', 'launch', 'announcement', 'release'],
                    'match_type' => 'phrase',
                    'exclude_keywords' => ['competitor', 'other brands'],
                    'hashtags' => ['#ProductLaunch', '#NewRelease']
                ]),
                'is_active' => false,
                'severity' => 'low',
                'threshold_type' => 'time_window',
                'threshold_value' => 25.0,
                'time_window_minutes' => 360,
                'must_match_all' => false,
                'custom_message_template' => 'Product launch mention: {content_preview}',
                'cooldown_minutes' => 180,
                'created_by' => $user->id,
            ],
            [
                'name' => 'Customer Service Escalation',
                'description' => 'Identifies customer service issues requiring escalation.',
                'condition_type' => 'combination',
                'condition_parameters' => json_encode([
                    'conditions' => [
                        [
                            'type' => 'sentiment',
                            'parameters' => ['sentiment_threshold' => -0.7]
                        ],
                        [
                            'type' => 'keyword',
                            'parameters' => ['keywords' => ['customer service', 'support', 'help', 'complaint']]
                        ]
                    ],
                    'logic_operator' => 'AND',
                    'urgency_keywords' => ['urgent', 'immediately', 'asap', 'emergency']
                ]),
                'is_active' => true,
                'severity' => 'high',
                'threshold_type' => 'occurrence',
                'threshold_value' => 2,
                'time_window_minutes' => 30,
                'must_match_all' => true,
                'custom_message_template' => 'Customer service escalation needed: {urgency_level}',
                'cooldown_minutes' => 0,
                'created_by' => $user->id,
            ]
        ];

        foreach ($conditions as $index => $condition) {
            // Assign alert conditions to different services in a round-robin fashion
            $service = $services->skip($index % $services->count())->first();
            
            AlertCondition::create(array_merge($condition, [
                'service_id' => $service->id,
            ]));
        }
        
        $this->command->info('Alert conditions created successfully!');
    }
}
