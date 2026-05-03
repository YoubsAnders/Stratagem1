<?php

namespace App\Livewire\Dashboard\Widgets;

use Livewire\Component;
use App\Models\CapturedInformation; // Although we use DB::, good to have the model reference
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log; // For error logging

class WordBubble extends Component
{
    public array $words = []; // Explicitly type as array
    public ?string $startDate = null; // Explicit nullable string
    public ?string $endDate = null;   // Explicit nullable string
    public int|string|null $serviceId = null;

    protected $listeners = ['dateRangeUpdated' => 'loadWords'];

    public function mount($startDate, $endDate, $serviceId = null)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        // Ensure serviceId is handled correctly (cast to int if needed, or keep as is)
        $this->serviceId = $serviceId !== '' ? $serviceId : null;
        $this->loadWords();
    }

    // Accept data array from event, or use current properties
    public function loadWords($data = null): void
    {
        if ($data) {
            $this->startDate = $data['startDate'] ?? $this->startDate;
            $this->endDate = $data['endDate'] ?? $this->endDate;
            // Handle potential empty string from wire:model
            $this->serviceId = ($data['serviceId'] ?? $this->serviceId) !== '' ? ($data['serviceId'] ?? $this->serviceId) : null;
        }

        // Validate dates early
        try {
            $start = Carbon::parse($this->startDate)->startOfDay();
            $end = Carbon::parse($this->endDate)->endOfDay();
        } catch (\Exception $e) {
            Log::warning('WordBubble: Invalid date range provided.', [
                'startDate' => $this->startDate,
                'endDate' => $this->endDate,
                'exception' => $e->getMessage()
            ]);
            $this->words = [];
            $this->dispatch('wordBubbleDataUpdated', $this->words);
            return;
        }

        // Generate robust cache key
        $cacheKey = 'word_bubble_' . md5("{$start->toISOString()}_{$end->toISOString()}_{$this->serviceId}");

        // Use Cache::remember for cleaner logic
        $this->words = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($start, $end) {
            try {
                // --- Optimized Query using PostgreSQL JSONB functions ---
                // Assumes index exists on (service_id, date_captured) for efficient pre-filtering
                // Explicitly check for non-null, non-empty JSONB array
                $rawSql = "
                    SELECT
                        lower(trim(entities_table.entity_value)) AS word,
                        COUNT(*) as count
                    FROM captured_information
                    -- Use LATERAL join for better readability and potential optimization
                    CROSS JOIN LATERAL jsonb_array_elements_text(
                        CASE
                            WHEN key_entities IS NOT NULL AND jsonb_typeof(key_entities::jsonb) = 'array'
                            THEN key_entities::jsonb
                            ELSE '[]'::jsonb -- Handle non-array or null as empty array
                        END
                    ) AS entities_table(entity_value)
                    WHERE captured_information.date_captured BETWEEN ? AND ?
                      AND captured_information.key_entities IS NOT NULL
                      AND jsonb_array_length(captured_information.key_entities::jsonb) > 0
                      " . ($this->serviceId ? "AND captured_information.service_id = ?" : "") . "
                      AND trim(entities_table.entity_value) <> '' -- Exclude empty strings after trim
                    GROUP BY lower(trim(entities_table.entity_value))
                    ORDER BY count DESC
                    LIMIT 50
                ";

                $bindings = [$start, $end];
                if ($this->serviceId) {
                    $bindings[] = $this->serviceId;
                }

                // Execute the raw query
                $results = DB::select($rawSql, $bindings);

                // Pluck count by word from the result objects
                // Using collect for a more fluent approach, then pluck and toArray
                return collect($results)->pluck('count', 'word')->toArray();

                // --- End Optimized Query ---

            } catch (\Exception $e) {
                Log::error('WordBubble: Error executing word bubble query.', [
                    'exception' => $e->getMessage(),
                    'startDate' => $this->startDate,
                    'endDate' => $this->endDate,
                    'serviceId' => $this->serviceId,
                    // Avoid logging raw SQL with bindings directly for security, but context is helpful
                ]);
                return []; // Return empty array on error
            }
        });

        // Dispatch event with the loaded/refreshed data
        $this->dispatch('wordBubbleDataUpdated', $this->words);
    }

    public function render()
    {
        return view('livewire.dashboard.widgets.word-bubble', [
            'words' => $this->words // Pass data to view explicitly (optional, as public props are auto-bound)
        ]);
    }
}
