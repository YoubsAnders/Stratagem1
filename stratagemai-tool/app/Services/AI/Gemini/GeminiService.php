<?php

namespace App\Services\AI\Gemini;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\RequestException; // Ensure this is imported

abstract class GeminiService
{
    protected string $apiKey;
    protected string $baseUrl;
    protected int $timeout;

    public function __construct()
    {
        $this->apiKey = config('ai_services.providers.gemini.key');
        $this->baseUrl = config('ai_services.providers.gemini.base_url');
        $this->timeout = config('ai_services.providers.gemini.timeout');

        if (empty($this->apiKey)) {
            Log::warning('Google Gemini API key is not configured. AI services might be degraded.');
        }
    }

    protected function callGemini(array $contents, string $model, array $extraParams = []): array
    {
        if (empty($this->apiKey)) {
            return ['error' => 'API key missing', 'message' => 'Google Gemini API key is not configured.'];
        }

        try {
            // THE CRITICAL FIX IS HERE: Removed the redundant '/models/'
            // The $model variable already contains "models/gemini-..."
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->timeout($this->timeout)->post("{$this->baseUrl}/{$model}:generateContent?key={$this->apiKey}", array_merge([
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => 0.3,
                ],
            ], $extraParams));

            if ($response->successful()) {
                $text = $response->json('candidates.0.content.parts.0.text');
                $usageMetadata = $response->json('usageMetadata');

                // Attempt to decode JSON string if the response is a string that looks like JSON
                if (is_string($text) && (str_starts_with($text, '{') || str_starts_with($text, '['))) {
                    $decodedText = json_decode($text, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $text = $decodedText;
                    }
                }

                return [
                    'content' => $text,
                    'tokens_used' => $usageMetadata['totalTokenCount'] ?? null,
                    'cost_estimate' => $this->estimateGeminiCost($usageMetadata, $model),
                ];
            } else {
                Log::error('Google Gemini API request failed.', [
                    'status' => $response->status(),
                    'response' => $response->json(), // Log the full JSON response for better debugging
                    'model' => $model,
                    'url_attempted' => "{$this->baseUrl}/{$model}:generateContent?key=...", // Log the URL for debugging
                ]);
                return ['error' => 'API call failed', 'message' => $response->json('error.message', 'Unknown Gemini error.')];
            }
        } catch (RequestException $e) { // Use the correct exception type for Http facade
            Log::error('Google Gemini network error: ' . $e->getMessage(), [
                'status_code' => $e->response ? $e->response->status() : 'N/A',
                'response_body' => $e->response ? $e->response->body() : 'No response body.',
                'model' => $model,
                'trace' => $e->getTraceAsString(),
            ]);
            return ['error' => 'Network error', 'message' => $e->getMessage()];
        } catch (\Exception $e) {
            Log::error('Google Gemini unexpected error: ' . $e->getMessage(), [
                'model' => $model,
                'trace' => $e->getTraceAsString(),
            ]);
            return ['error' => 'Unexpected error', 'message' => $e->getMessage()];
        }
    }

    protected function estimateGeminiCost(?array $usage, string $model): ?float
    {
        if (!$usage || !isset($usage['totalTokenCount'])) {
            return null;
        }

        $totalTokens = $usage['totalTokenCount'];
        $costPerMillionTokens = 0; // Cost per 1,000,000 tokens (USD)

        // IMPORTANT: These are example prices. You MUST verify and update them
        // based on the latest Google Gemini pricing for your region and model usage.
        // Google often has different prices for input vs. output tokens.
        // For simplicity, this uses a single rate per model family.
        switch ($model) {
            // Gemini 1.5 Pro (example prices, check official docs)
            case 'models/gemini-1.5-pro':
            case 'models/gemini-1.5-pro-latest':
            case 'models/gemini-1.5-pro-002': // If this version is used
                $costPerMillionTokens = 7.00; // Example: $7.00 per 1M tokens
                break;

            // Gemini 1.5 Flash (example prices, check official docs)
            case 'models/gemini-1.5-flash':
            case 'models/gemini-1.5-flash-latest':
            case 'models/gemini-1.5-flash-002': // If this version is used
            case 'models/gemini-1.5-flash-8b': // Smallest Flash model
            case 'models/gemini-1.5-flash-8b-latest':
                $costPerMillionTokens = 0.35; // Example: $0.35 per 1M tokens
                break;

            // Gemini 2.5 Pro (example prices, check official docs)
            case 'models/gemini-2.5-pro':
            case 'models/gemini-2.5-pro-preview-03-25': // If using preview
            case 'models/gemini-2.5-pro-preview-05-06':
            case 'models/gemini-2.5-pro-preview-06-05':
                $costPerMillionTokens = 10.00; // Example: $10.00 per 1M tokens (higher quality)
                break;

            // Gemini 2.5 Flash (example prices, check official docs)
            case 'models/gemini-2.5-flash':
            case 'models/gemini-2.5-flash-preview-05-20': // If using preview
            case 'models/gemini-2.5-flash-lite-preview-06-17': // Flash-Lite
                $costPerMillionTokens = 0.50; // Example: $0.50 per 1M tokens
                break;

            // Deprecated/older models (set cost to 0 or handle as needed)
            case 'gemini-pro': // This is the deprecated alias
            case 'models/gemini-pro-vision': // Deprecated vision model
            case 'models/gemini-1.0-pro-vision-latest': // Deprecated vision model
                $costPerMillionTokens = 0.0; // Or a very low legacy price if still usable
                break;

            default:
                Log::warning("Unknown Gemini model for cost estimation: {$model}");
                $costPerMillionTokens = 0.0; // Default to 0 for unknown models
                break;
        }

        return ($totalTokens / 1_000_000) * $costPerMillionTokens;
    }
}
