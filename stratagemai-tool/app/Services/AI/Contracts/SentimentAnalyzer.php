<?php

namespace App\Services\AI\Contracts;

interface SentimentAnalyzer
{
    /**
     * Analyzes the sentiment of the given text.
     *
     * @param string $text The text to analyze.
     * @return array Returns an associative array with 'sentiment' (positive|negative|neutral) and 'score' (-1.0 to 1.0).
     */
    public function analyze(string $text): array;
}
