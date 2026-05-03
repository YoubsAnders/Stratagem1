<?php

namespace App\Services\AI\Gemini;

use App\Services\AI\Contracts\EntityExtractor;
use Illuminate\Support\Facades\Log;

class GeminiEntityExtractor extends GeminiService implements EntityExtractor
{
    public function extract(string $text): array
    {
        $model = config('ai_services.providers.gemini.entity_model');
        $systemPrompt = config('ai_services.prompts.entity_extraction');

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
            return [];
        }

        $result = $response['content'];
        return $result['entities'] ?? [];
    }
}
