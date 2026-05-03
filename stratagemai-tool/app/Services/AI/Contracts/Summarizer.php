<?php

namespace App\Services\AI\Contracts;

interface Summarizer
{
    /**
     * Generates a summary of the provided content.
     *
     * @param string $content The content to summarize.
     * @param array $options Optional parameters like 'length', 'format', 'prompt_override'.
     * @return array Returns an associative array with 'summary' (string), 'tokens_used' (int|null), 'cost_estimate' (float|null).
     */
    public function summarize(string $content, array $options = []): array;
}
