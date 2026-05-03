<?php

namespace App\Services\AI\OpenAI;

use App\Services\AI\Contracts\SentimentAnalyzer;
use Illuminate\Support\Facades\Log;

class OpenAISentimentAnalyzer extends OpenAIService implements SentimentAnalyzer
{
    public function analyze(string $text): array
    {
        $model = config('ai_services.providers.openai.sentiment_model');
        $systemPrompt = config('ai_services.prompts.sentiment_analysis');

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $text]
        ];

        $response = $this->callOpenAI($messages, $model, [
            'max_tokens' => 50,
            'response_format' => ['type' => 'json_object'],
        ]);

        if (isset($response['error'])) {
            return ['sentiment' => 'neutral', 'score' => 0.0];
        }

        $content = $response['content'];
        $result = json_decode($content, true);

        return [
            'sentiment' => $result['sentiment'] ?? 'neutral',
            'score' => $result['score'] ?? 0.0
        ];
    }
}
