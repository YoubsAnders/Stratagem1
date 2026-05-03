<?php

namespace App\Services\AI\OpenAI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

abstract class OpenAIService
{
    protected string $apiKey;
    protected string $baseUrl;
    protected int $timeout;

    public function __construct()
    {
        $this->apiKey = config('ai_services.providers.openai.key');
        $this->baseUrl = config('ai_services.providers.openai.base_url');
        $this->timeout = config('ai_services.providers.openai.timeout');

        if (empty($this->apiKey)) {
            Log::warning('OpenAI API key is not configured. AI services might be degraded.');
        }
    }

    protected function callOpenAI(array $messages, string $model, array $extraParams = []): array
    {
        if (empty($this->apiKey)) {
            return ['error' => 'API key missing', 'message' => 'OpenAI API key is not configured.'];
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->timeout($this->timeout)->post("{$this->baseUrl}/chat/completions", array_merge([
                'model' => $model,
                'messages' => $messages,
                'temperature' => 0.3,
            ], $extraParams));

            if ($response->successful()) {
                $content = $response->json('choices.0.message.content');
                $usage = $response->json('usage');
                return [
                    'content' => $content,
                    'tokens_used' => $usage['total_tokens'] ?? null,
                    'cost_estimate' => $this->estimateOpenAICost($usage, $model),
                ];
            } else {
                Log::error('OpenAI API request failed.', [
                    'status' => $response->status(),
                    'response' => $response->json(),
                    'model' => $model,
                ]);
                return ['error' => 'API call failed', 'message' => $response->json('error.message', 'Unknown OpenAI error.')];
            }
        } catch (\Illuminate\Http\Client\RequestException $e) {
            Log::error('OpenAI network error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return ['error' => 'Network error', 'message' => $e->getMessage()];
        } catch (\Exception $e) {
            Log::error('OpenAI unexpected error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return ['error' => 'Unexpected error', 'message' => $e->getMessage()];
        }
    }

    protected function estimateOpenAICost(?array $usage, string $model): ?float
    {
        if (!$usage || !isset($usage['prompt_tokens']) || !isset($usage['completion_tokens'])) {
            return null;
        }

        $inputCostPerToken = 0;
        $outputCostPerToken = 0;

        switch ($model) {
            case 'gpt-3.5-turbo':
                $inputCostPerToken = 0.0000005; // $0.50 / 1M tokens
                $outputCostPerToken = 0.0000015; // $1.50 / 1M tokens
                break;
            case 'gpt-4o-mini':
                $inputCostPerToken = 0.00000015; // $0.15 / 1M tokens
                $outputCostPerToken = 0.0000006; // $0.60 / 1M tokens
                break;
            case 'gpt-4o':
                $inputCostPerToken = 0.0000025; // $2.50 / 1M tokens (updated pricing)
                $outputCostPerToken = 0.00001; // $10.00 / 1M tokens
                break;
            case 'gpt-4':
                $inputCostPerToken = 0.00003; // $30 / 1M tokens
                $outputCostPerToken = 0.00006; // $60 / 1M tokens
                break;
            default:
                // Default to gpt-4o-mini pricing
                $inputCostPerToken = 0.00000015;
                $outputCostPerToken = 0.0000006;
                break;
        }

        return ($usage['prompt_tokens'] * $inputCostPerToken) + ($usage['completion_tokens'] * $outputCostPerToken);
    }
}
