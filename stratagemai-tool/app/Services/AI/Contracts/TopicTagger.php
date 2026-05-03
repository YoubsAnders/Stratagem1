<?php

namespace App\Services\AI\Contracts;

interface TopicTagger
{
    /**
     * Extracts topic tags from the given text.
     *
     * @param string $text The text to tag.
     * @return array Returns an array of topic tags (strings).
     */
    public function tag(string $text): array;
}
