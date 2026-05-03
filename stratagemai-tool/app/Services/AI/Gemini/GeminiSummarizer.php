<?php

namespace App\Services\AI\Gemini;

use App\Services\AI\Contracts\Summarizer;
use Illuminate\Support\Facades\Log;

class GeminiSummarizer extends GeminiService implements Summarizer
{
    public function summarize(string $content, array $options = []): array
    {
        $model = config('ai_services.providers.gemini.summarization_model');
        
        // Get system prompt based on selection
        $systemPromptKey = $options['system_prompt'] ?? 'summarization_system';
        $systemPrompt = config("ai_services.prompts.{$systemPromptKey}") ?? config('ai_services.prompts.summarization_system');
        
        $userPromptTemplate = config('ai_services.prompts.summarization_user');

        // Add language instruction to system prompt
        $language = $options['language'] ?? 'en';
        $languageInstruction = $this->getLanguageInstruction($language);
        $systemPrompt .= "\n\n" . $languageInstruction;

        $userPrompt = str_replace(
            ['{length}', '{format}', '{content}'],
            [$options['length'] ?? 'medium', $options['format'] ?? 'paragraph', $content],
            $userPromptTemplate
        );

        // If there's a custom prompt override, use it instead of the template
        if (!empty($options['prompt_override'])) {
            $userPrompt = $options['prompt_override'] . "\n\nData: " . $content;
        }

        $contents = [
            ['role' => 'user', 'parts' => [['text' => $systemPrompt . "\n\n" . $userPrompt]]]
        ];

        $maxTokens = $this->getMaxTokensForLength($options['length'] ?? 'medium');

        $response = $this->callGemini($contents, $model, [
            'generationConfig' => [
                'temperature' => $options['temperature'] ?? 0.3,
                'maxOutputTokens' => $maxTokens,
            ],
            'safetySettings' => [
                ['category' => 'HARM_CATEGORY_HARASSMENT', 'threshold' => 'BLOCK_NONE'],
                ['category' => 'HARM_CATEGORY_HATE_SPEECH', 'threshold' => 'BLOCK_NONE'],
                ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => 'BLOCK_NONE'],
                ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => 'BLOCK_NONE'],
            ],
        ]);

        if (isset($response['error'])) {
            return [
                'summary' => $response['message'],
                'tokens_used' => null,
                'cost_estimate' => null
            ];
        }

        return [
            'summary' => $response['content'],
            'tokens_used' => $response['tokens_used'],
            'cost_estimate' => $response['cost_estimate'],
        ];
    }

    protected function getMaxTokensForLength(string $length): int
    {
        return match ($length) {
            'short' => 150,
            'medium' => 300,
            'long' => 600,
            default => 300,
        };
    }

    protected function getLanguageInstruction(string $language): string
    {
        $languageNames = [
            'en' => 'English',
            'fr' => 'French',
            'es' => 'Spanish',
            'de' => 'German',
            'it' => 'Italian',
            'pt' => 'Portuguese',
            'ar' => 'Arabic',
            'zh' => 'Chinese',
            'ja' => 'Japanese',
            'ko' => 'Korean',
            'ru' => 'Russian',
            'hi' => 'Hindi',
        ];

        $languageName = $languageNames[$language] ?? 'English';
        return "IMPORTANT: Provide your response in {$languageName} language only.";
    }
}