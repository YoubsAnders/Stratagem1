<?php

namespace App\Services\AI\OpenAI;

use App\Services\AI\Contracts\EntityExtractor;
use Illuminate\Support\Facades\Log;

class OpenAIEntityExtractor extends OpenAIService implements EntityExtractor
{
    public function extract(string $text): array
    {
        $model = config('ai_services.providers.openai.entity_model');
        $systemPrompt = config('ai_services.prompts.entity_extraction');

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $text]
        ];

        $response = $this->callOpenAI($messages, $model, [
            'response_format' => ['type' => 'json_object'],
        ]);

        if (isset($response['error'])) {
            return [];
        }

        $content = $response['content'];
        $result = json_decode($content, true);
        return $result['entities'] ?? [];
    }
}
