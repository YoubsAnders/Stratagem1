<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\AI\Contracts\SentimentAnalyzer;
use App\Services\AI\Contracts\EntityExtractor;
use App\Services\AI\Contracts\TopicTagger;
use App\Services\AI\Contracts\Summarizer;
use App\Services\AI\OpenAI\OpenAISentimentAnalyzer;
use App\Services\AI\OpenAI\OpenAIEntityExtractor;
use App\Services\AI\OpenAI\OpenAITopicTagger;
use App\Services\AI\OpenAI\OpenAISummarizer;
use App\Services\AI\Gemini\GeminiSentimentAnalyzer;
use App\Services\AI\Gemini\GeminiEntityExtractor;
use App\Services\AI\Gemini\GeminiTopicTagger;
use App\Services\AI\Gemini\GeminiSummarizer;
use App\Services\AI\DataPreprocessor;
use App\Services\AI\EnhancedAIAnalyzer;

class AiServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(SentimentAnalyzer::class, function ($app) {
            $provider = config('ai_services.default_sentiment_provider');
            return match ($provider) {
                'openai' => $app->make(OpenAISentimentAnalyzer::class),
                'gemini' => $app->make(GeminiSentimentAnalyzer::class),
                default => $app->make(OpenAISentimentAnalyzer::class),
            };
        });

        $this->app->singleton(EntityExtractor::class, function ($app) {
            $provider = config('ai_services.default_entity_provider');
            return match ($provider) {
                'openai' => $app->make(OpenAIEntityExtractor::class),
                'gemini' => $app->make(GeminiEntityExtractor::class),
                default => $app->make(OpenAIEntityExtractor::class),
            };
        });

        $this->app->singleton(TopicTagger::class, function ($app) {
            $provider = config('ai_services.default_topic_provider');
            return match ($provider) {
                'openai' => $app->make(OpenAITopicTagger::class),
                'gemini' => $app->make(GeminiTopicTagger::class),
                default => $app->make(OpenAITopicTagger::class),
            };
        });

        $this->app->singleton(Summarizer::class, function ($app) {
            $provider = config('ai_services.default_summarization_provider');
            return match ($provider) {
                'openai' => $app->make(OpenAISummarizer::class),
                'gemini' => $app->make(GeminiSummarizer::class),
                default => $app->make(OpenAISummarizer::class),
            };
        });

        // Register enhanced AI services
        $this->app->singleton(DataPreprocessor::class);
        $this->app->singleton(EnhancedAIAnalyzer::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        //
    }
}
