<?php

namespace App\Services\AI;

use Illuminate\Support\Collection;
use Carbon\Carbon;

class DataPreprocessor
{
    /**
     * Enhanced data preparation with better structure and context
     */
    public function prepareDataForAnalysis(Collection $information, array $options = []): array
    {
        $analysisType = $options['analysis_type'] ?? 'general';
        $includeMetadata = $options['include_metadata'] ?? true;
        $groupByDate = $options['group_by_date'] ?? false;
        
        $prepared = [
            'metadata' => $this->generateMetadata($information),
            'content' => $this->formatContent($information, $analysisType),
            'context' => $this->buildContext($information, $analysisType),
        ];
        
        if ($groupByDate) {
            $prepared['temporal_data'] = $this->groupByTimeframe($information);
        }
        
        return $prepared;
    }
    
    private function generateMetadata(Collection $information): array
    {
        return [
            'total_records' => $information->count(),
            'date_range' => [
                'start' => $information->min('date_captured'),
                'end' => $information->max('date_captured'),
                'span_days' => Carbon::parse($information->min('date_captured'))->diffInDays($information->max('date_captured'))
            ],
            'sources' => $information->pluck('source_url')->unique()->count(),
            'entities' => [
                'keywords' => $information->where('monitorable_type', 'App\\Models\\Keyword')->pluck('monitorable.phrase')->unique()->values(),
                'competitors' => $information->where('monitorable_type', 'App\\Models\\Competitor')->pluck('monitorable.name')->unique()->values(),
            ],
            'sentiment_distribution' => $this->getSentimentDistribution($information),
        ];
    }
    
    private function formatContent(Collection $information, string $analysisType): string
    {
        $formattedContent = [];
        
        foreach ($information as $item) {
            $itemContent = [];
            
            // Enhanced header with more context
            $itemContent[] = "=== RECORD #{$item->id} ===";
            $itemContent[] = "Date: {$item->date_captured}";
            $itemContent[] = "Source: {$item->source_url}";
            $entityName = $item->monitorable->phrase ?? $item->monitorable->name ?? 'Unknown';
            $itemContent[] = "Entity: {$entityName}";
            
            if ($item->sentiment) {
                $itemContent[] = "Sentiment: {$item->sentiment} (Score: {$item->sentiment_score})";
            }
            
            // Structured content based on analysis type
            if ($analysisType === 'port_traffic_flow' && $item->content) {
                $itemContent[] = $this->extractTrafficData($item->content);
            } elseif ($analysisType === 'cargo_forecasting' && $item->content) {
                $itemContent[] = $this->extractCargoData($item->content);
            } else {
                $itemContent[] = "Title: " . ($item->title ?: 'N/A');
                $itemContent[] = "Content: " . ($item->content ?: 'N/A');
            }
            
            if ($item->summary) {
                $itemContent[] = "Summary: " . $item->summary;
            }
            
            $formattedContent[] = implode("\n", $itemContent);
        }
        
        return implode("\n\n--- RECORD SEPARATOR ---\n\n", $formattedContent);
    }
    
    private function buildContext(Collection $information, string $analysisType): string
    {
        $context = [];
        
        // Add temporal context
        $dateRange = Carbon::parse($information->min('date_captured'))->diffInDays($information->max('date_captured'));
        $context[] = "ANALYSIS CONTEXT:";
        $context[] = "- Data spans {$dateRange} days ({$information->min('date_captured')} to {$information->max('date_captured')})";
        $context[] = "- Total records: {$information->count()}";
        
        // Add domain-specific context
        if (str_contains($analysisType, 'port_') || str_contains($analysisType, 'cargo_') || str_contains($analysisType, 'vessel_')) {
            $context[] = "- Maritime domain analysis requested";
            $context[] = "- Focus on operational efficiency, trade patterns, and port performance";
        }
        
        // Add entity context
        $keywords = $information->where('monitorable_type', 'App\\Models\\Keyword')->pluck('monitorable.phrase')->filter()->unique();
        $competitors = $information->where('monitorable_type', 'App\\Models\\Competitor')->pluck('monitorable.name')->filter()->unique();
        
        if ($keywords->isNotEmpty()) {
            $context[] = "- Monitored keywords: " . $keywords->implode(', ');
        }
        if ($competitors->isNotEmpty()) {
            $context[] = "- Monitored competitors: " . $competitors->implode(', ');
        }
        
        return implode("\n", $context);
    }
    
    private function extractTrafficData(string $content): string
    {
        // Look for traffic-related patterns
        $patterns = [
            'vessel.*arrival|departure',
            'traffic.*flow|volume',
            'berth.*occupancy|utilization',
            'congestion|delay|waiting',
            'throughput|capacity'
        ];
        
        $extracted = [];
        foreach ($patterns as $pattern) {
            if (preg_match_all("/{$pattern}[^.]*\./i", $content, $matches)) {
                $extracted = array_merge($extracted, $matches[0]);
            }
        }
        
        return !empty($extracted) 
            ? "Traffic-related content: " . implode(' ', array_unique($extracted))
            : "Content: " . $content;
    }
    
    private function extractCargoData(string $content): string
    {
        // Look for cargo-related patterns
        $patterns = [
            'cargo.*volume|tonnage|containers',
            'import|export.*statistics',
            'freight.*rates|costs',
            'seasonal.*trends|patterns',
            'commodity.*types|categories'
        ];
        
        $extracted = [];
        foreach ($patterns as $pattern) {
            if (preg_match_all("/{$pattern}[^.]*\./i", $content, $matches)) {
                $extracted = array_merge($extracted, $matches[0]);
            }
        }
        
        return !empty($extracted) 
            ? "Cargo-related content: " . implode(' ', array_unique($extracted))
            : "Content: " . $content;
    }
    
    private function groupByTimeframe(Collection $information): array
    {
        return $information->groupBy(function ($item) {
            return Carbon::parse($item->date_captured)->format('Y-m-d');
        })->map(function ($items, $date) {
            return [
                'date' => $date,
                'count' => $items->count(),
                'sentiment_avg' => $items->avg('sentiment_score'),
                'sources' => $items->pluck('source_url')->unique()->count(),
            ];
        })->values()->toArray();
    }
    
    private function getSentimentDistribution(Collection $information): array
    {
        $sentiments = $information->whereNotNull('sentiment')->groupBy('sentiment');
        
        return [
            'positive' => $sentiments->get('positive', collect())->count(),
            'neutral' => $sentiments->get('neutral', collect())->count(),
            'negative' => $sentiments->get('negative', collect())->count(),
            'average_score' => $information->avg('sentiment_score'),
        ];
    }
}
