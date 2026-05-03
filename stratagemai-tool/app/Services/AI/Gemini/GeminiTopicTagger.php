<?php

namespace App\Services\AI\Gemini;

use App\Services\AI\Contracts\TopicTagger;
use Illuminate\Support\Facades\Log;

class GeminiTopicTagger extends GeminiService implements TopicTagger
{
    public function tag(string $text): array
    {
        $model = config('ai_services.providers.gemini.topic_model');
        $systemPrompt = config('ai_services.prompts.topic_tagging');

        $contents = [
            ['role' => 'user', 'parts' => [['text' => $systemPrompt . "\nText: " . $text]]]
        ];

        $response = $this->callGemini($contents, $model, [
            'safetySettings' => [
                ['category' => 'HARM_CATEGORY_HARASSMENT', 'threshold' => 'BLOCK_NONE'],
                ['category' => 'HARM_CATEGORY_HATE_SPEECH', 'threshold' => 'BLOCK_NONE'],
                ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => 'BLOCK_NONE'],
                ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => 'BLOCK_NONE'],
            ],
            'generationConfig' => ['maxOutputTokens' => 100],
        ]);

        if (isset($response['error'])) {
            return [];
        }

        $result = $response['content'];
        return $result['tags'] ?? [];
    }
}