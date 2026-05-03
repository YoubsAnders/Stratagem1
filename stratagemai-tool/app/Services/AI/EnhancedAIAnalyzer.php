<?php

namespace App\Services\AI;

use App\Services\AI\Contracts\Summarizer as AISummarizerContract;
use App\Services\AI\DataPreprocessor;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class EnhancedAIAnalyzer
{
    protected AISummarizerContract $aiSummarizer;
    protected DataPreprocessor $preprocessor;
    
    public function __construct(AISummarizerContract $aiSummarizer, DataPreprocessor $preprocessor)
    {
        $this->aiSummarizer = $aiSummarizer;
        $this->preprocessor = $preprocessor;
    }
    
    /**
     * Enhanced analysis with better data preparation and validation
     */
    public function analyzeData(Collection $information, array $options = []): array
    {
        $startTime = microtime(true);
        
        // Validate input data
        $validation = $this->validateInputData($information, $options);
        if (!$validation['valid']) {
            return [
                'error' => true,
                'message' => $validation['message'],
                'suggestions' => $validation['suggestions'] ?? [],
            ];
        }
        
        // Enhanced data preparation
        $systemPrompt = $options['system_prompt'] ?? 'summarization_system';
        $preprocessOptions = [
            'analysis_type' => $systemPrompt,
            'include_metadata' => true,
            'group_by_date' => $this->shouldGroupByDate($systemPrompt),
        ];
        
        $preparedData = $this->preprocessor->prepareDataForAnalysis($information, $preprocessOptions);
        
        // Build enhanced content with context
        $enhancedContent = $this->buildEnhancedContent($preparedData, $options);
        
        // Add domain-specific instructions
        $enhancedOptions = $this->enhanceOptions($options, $preparedData, $systemPrompt);
        
        // Call AI service
        $result = $this->aiSummarizer->summarize($enhancedContent, $enhancedOptions);
        
        // Add analysis metadata
        $result['analysis_metadata'] = [
            'processing_time' => round(microtime(true) - $startTime, 2),
            'data_quality_score' => $this->calculateDataQualityScore($information),
            'analysis_type' => $systemPrompt,
            'data_coverage' => $preparedData['metadata'],
            'recommendations' => $this->generateRecommendations($information, $systemPrompt),
        ];
        
        return $result;
    }
    
    /**
     * Validate input data quality and provide feedback
     */
    private function validateInputData(Collection $information, array $options): array
    {
        $errors = [];
        $suggestions = [];
        
        // Check data volume
        if ($information->count() < 3) {
            $errors[] = "Insufficient data for reliable analysis";
            $suggestions[] = "Consider expanding your date range or adding more monitoring entities";
        }
        
        // Check data quality
        $hasContent = $information->whereNotNull('content')->count();
        $contentRatio = $hasContent / $information->count();
        
        if ($contentRatio < 0.5) {
            $errors[] = "Low content quality - many records lack detailed information";
            $suggestions[] = "Review data sources to ensure proper content extraction";
        }
        
        // Check for maritime-specific analysis with inappropriate data
        $systemPrompt = $options['system_prompt'] ?? '';
        if ($this->isMaritimeAnalysis($systemPrompt)) {
            $maritimeKeywords = ['port', 'ship', 'cargo', 'vessel', 'marine', 'maritime', 'freight', 'container'];
            $hasMaritimeContent = $information->filter(function ($item) use ($maritimeKeywords) {
                $text = strtolower(($item->content ?? '') . ' ' . ($item->title ?? ''));
                return collect($maritimeKeywords)->some(fn($keyword) => str_contains($text, $keyword));
            })->count();
            
            if ($hasMaritimeContent < ($information->count() * 0.3)) {
                $errors[] = "Limited maritime-related content detected for port analysis";
                $suggestions[] = "Ensure monitoring keywords include maritime and port-related terms";
                $suggestions[] = "Consider adding shipping, logistics, or port authority sources";
            }
        }
        
        // Check temporal distribution
        $dateSpan = $information->max('date_captured') 
            ? Carbon::parse($information->min('date_captured'))->diffInDays($information->max('date_captured'))
            : 0;
            
        if ($dateSpan > 180 && $information->count() < 50) {
            $suggestions[] = "Consider shorter time periods for more focused analysis";
        }
        
        return [
            'valid' => empty($errors),
            'message' => implode('; ', $errors),
            'suggestions' => $suggestions,
        ];
    }
    
    /**
     * Build enhanced content with proper structure and context
     */
    private function buildEnhancedContent(array $preparedData, array $options): string
    {
        $content = [];
        
        // Add context header
        $content[] = "ANALYSIS CONTEXT AND METADATA:";
        $content[] = $preparedData['context'];
        $content[] = "";
        
        // Add metadata summary for context
        $metadata = $preparedData['metadata'];
        $content[] = "DATA OVERVIEW:";
        $content[] = "- Records: {$metadata['total_records']}";
        $content[] = "- Time span: {$metadata['date_range']['span_days']} days";
        $content[] = "- Unique sources: {$metadata['sources']}";
        
        if (!empty($metadata['sentiment_distribution']['average_score'])) {
            $avgSentiment = round($metadata['sentiment_distribution']['average_score'], 2);
            $content[] = "- Average sentiment: {$avgSentiment}";
        }
        
        $content[] = "";
        $content[] = "DETAILED DATA FOR ANALYSIS:";
        $content[] = $preparedData['content'];
        
        // Add temporal data if available
        if (isset($preparedData['temporal_data'])) {
            $content[] = "";
            $content[] = "TEMPORAL TRENDS:";
            foreach ($preparedData['temporal_data'] as $dayData) {
                $content[] = "Date: {$dayData['date']} - Records: {$dayData['count']}, Avg Sentiment: " . round($dayData['sentiment_avg'] ?? 0, 2);
            }
        }
        
        return implode("\n", $content);
    }
    
    /**
     * Enhance options based on analysis type and data characteristics
     */
    private function enhanceOptions(array $options, array $preparedData, string $systemPrompt): array
    {
        $enhanced = $options;
        
        // Adjust length based on data volume
        $recordCount = $preparedData['metadata']['total_records'];
        if ($recordCount > 100 && ($options['length'] ?? 'medium') === 'short') {
            $enhanced['length'] = 'medium'; // More data needs more comprehensive analysis
        }
        
        // Add analysis-specific instructions
        if ($this->isMaritimeAnalysis($systemPrompt)) {
            $enhanced['temperature'] = 0.2; // More precise for technical analysis
            
            // Add specific maritime context to the prompt
            if (!empty($options['prompt_override'])) {
                $enhanced['prompt_override'] = $options['prompt_override'] . 
                    "\n\nIMPORTANT: Focus on quantifiable maritime metrics, operational efficiency indicators, and actionable recommendations for port management.";
            }
        }
        
        // Adjust temperature based on analysis type
        if (in_array($systemPrompt, ['financial_performance', 'cargo_forecasting', 'competitiveness_benchmarking'])) {
            $enhanced['temperature'] = 0.1; // Very precise for analytical tasks
        }
        
        return $enhanced;
    }
    
    /**
     * Calculate data quality score (0-1)
     */
    private function calculateDataQualityScore(Collection $information): float
    {
        $score = 0;
        $total = $information->count();
        
        // Content completeness (40% of score)
        $hasContent = $information->whereNotNull('content')->where('content', '!=', '')->count();
        $score += ($hasContent / $total) * 0.4;
        
        // Title completeness (20% of score)
        $hasTitle = $information->whereNotNull('title')->where('title', '!=', '')->count();
        $score += ($hasTitle / $total) * 0.2;
        
        // Source diversity (20% of score)
        $uniqueSources = $information->pluck('source_url')->unique()->count();
        $sourceScore = min(1, $uniqueSources / max(1, $total * 0.1)); // Ideal: 10% unique sources
        $score += $sourceScore * 0.2;
        
        // Sentiment analysis availability (10% of score)
        $hasSentiment = $information->whereNotNull('sentiment')->count();
        $score += ($hasSentiment / $total) * 0.1;
        
        // Temporal distribution (10% of score)
        $dateSpan = $information->max('date_captured') 
            ? Carbon::parse($information->min('date_captured'))->diffInDays($information->max('date_captured'))
            : 0;
        $temporalScore = $dateSpan > 0 ? min(1, $dateSpan / 30) : 0; // Ideal: 30+ days
        $score += $temporalScore * 0.1;
        
        return round($score, 2);
    }
    
    /**
     * Generate recommendations based on analysis type and data
     */
    private function generateRecommendations(Collection $information, string $systemPrompt): array
    {
        $recommendations = [];
        
        $dataQuality = $this->calculateDataQualityScore($information);
        
        if ($dataQuality < 0.7) {
            $recommendations[] = "Consider improving data collection to include more detailed content and diverse sources";
        }
        
        if ($this->isMaritimeAnalysis($systemPrompt)) {
            $recommendations[] = "For more accurate maritime analysis, include operational data such as vessel schedules, cargo manifests, and port statistics";
            $recommendations[] = "Consider monitoring additional maritime industry sources and regulatory announcements";
        }
        
        $recordCount = $information->count();
        if ($recordCount < 20) {
            $recommendations[] = "Expand monitoring scope or time range for more comprehensive analysis";
        }
        
        return $recommendations;
    }
    
    private function shouldGroupByDate(string $systemPrompt): bool
    {
        return in_array($systemPrompt, [
            'cargo_forecasting',
            'vessel_scheduling',
            'weather_impact',
            'port_traffic_flow'
        ]);
    }
    
    private function isMaritimeAnalysis(string $systemPrompt): bool
    {
        return str_contains($systemPrompt, 'port_') || 
               str_contains($systemPrompt, 'vessel_') || 
               str_contains($systemPrompt, 'cargo_') ||
               str_contains($systemPrompt, 'container_') ||
               in_array($systemPrompt, ['economic_impact', 'supply_chain_disruption']);
    }
}
