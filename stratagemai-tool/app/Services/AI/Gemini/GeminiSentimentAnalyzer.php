<?php

namespace App\Services\AI\Gemini;

use App\Services\AI\Contracts\SentimentAnalyzer;
use Illuminate\Support\Facades\Log;

class GeminiSentimentAnalyzer extends GeminiService implements SentimentAnalyzer
{
    public function analyze(string $text): array
    {
        $model = config('ai_services.providers.gemini.sentiment_model');
        $systemPrompt = config('ai_services.prompts.sentiment_analysis');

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
        ]);

        if (isset($response['error'])) {
            return ['sentiment' => 'neutral', 'score' => 0.0];
        }

        $result = $response['content'];
        return [
            'sentiment' => $result['sentiment'] ?? 'neutral',
            'score' => $result['score'] ?? 0.0
        ];
    }
}
