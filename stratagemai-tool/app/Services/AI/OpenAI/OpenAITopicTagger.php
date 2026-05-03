<?php

namespace App\Services\AI\OpenAI;

use App\Services\AI\Contracts\TopicTagger;
use Illuminate\Support\Facades\Log;

class OpenAITopicTagger extends OpenAIService implements TopicTagger
{
    public function tag(string $text): array
    {
        $model = config('ai_services.providers.openai.topic_model');
        $systemPrompt = config('ai_services.prompts.topic_tagging');

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $text]
        ];

        $response = $this->callOpenAI($messages, $model, [
            'response_format' => ['type' => 'json_object'],
            'max_tokens' => 100,
        ]);

        if (isset($response['error'])) {
            return [];
        }

        $content = $response['content'];
        $result = json_decode($content, true);
        return $result['tags'] ?? [];
    }
}
