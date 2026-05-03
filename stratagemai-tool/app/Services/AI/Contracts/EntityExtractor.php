<?php

namespace App\Services\AI\Contracts;

interface EntityExtractor
{
    /**
     * Extracts key entities (people, organizations, locations) from the given text.
     *
     * @param string $text The text to extract entities from.
     * @return array Returns an array of entities, each with 'entity' (name) and 'type' (PERSON|ORGANIZATION|LOCATION).
     */
    public function extract(string $text): array;
}
