<?php

namespace App\Livewire\Dashboard\Widgets;

use Carbon\Carbon;
use Livewire\Component;
use App\Models\GeographicFocus;
use App\Models\CapturedInformation; // Although we'll use DB:: for the main query
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class GeographicMap extends Component
{
    public array $mapData = [];
    public ?string $startDate = null;
    public ?string $endDate = null;
    public int|string|null $serviceId = null;

    protected int $cacheDurationMinutes = 10;
    protected int $geoLookupCacheDurationMinutes = 60 * 24; // 24 hours

    protected $listeners = ['dateRangeUpdated' => 'loadMapData'];

    public function mount($startDate, $endDate, $serviceId = null)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->serviceId = $serviceId;
        $this->loadMapData();
    }

    public function loadMapData($data = null)
    {
        if ($data) {
            $this->startDate = $data['startDate'] ?? $this->startDate;
            $this->endDate = $data['endDate'] ?? $this->endDate;
            $this->serviceId = $data['serviceId'] ?? $this->serviceId;
        }

        // Validate dates early
        try {
            $start = Carbon::parse($this->startDate)->startOfDay();
            $end = Carbon::parse($this->endDate)->endOfDay();
        } catch (\Exception $e) {
            Log::warning('GeographicMap: Invalid date range', [
                'startDate' => $this->startDate,
                'endDate' => $this->endDate,
                'exception' => $e
            ]);
            $this->mapData = [];
            $this->dispatch('geographicMapDataUpdated', $this->mapData);
            return;
        }

        // Generate a unique cache key for the map data based on filters
        $mapDataCacheKey = 'geographic_map_' . md5("{$start->format('Y-m-d H:i:s')}_{$end->format('Y-m-d H:i:s')}_{$this->serviceId}");

        // Attempt to load from cache
        $cachedMapData = Cache::get($mapDataCacheKey);
        if ($cachedMapData !== null) {
            $this->mapData = $cachedMapData;
            $this->dispatch('geographicMapDataUpdated', $this->mapData);
            return;
        }

        // --- Optimized Data Loading using Database Aggregation ---

        // 1. Aggregate location identifiers and counts in the database (PostgreSQL specific)
        // This replaces the chunking/PHP processing loop.
        // It assumes geographic_focus is a JSONB array containing either strings (codes/names)
        // or objects with 'name' or 'code' fields.
        // This query gets the distinct identifiers and their counts.
        // Note: This is a simplified aggregation assuming identifiers are strings or have a 'name'/'code' field.
        // More complex logic might be needed if the structure varies significantly.
        $rawAggregationQuery = "
            SELECT
                -- Extract the identifier string from the JSON element.
                -- This handles both string elements and object elements with 'name' or 'code'.
                -- You might need to adjust this CASE statement based on your exact data structure.
                CASE
                    WHEN jsonb_typeof(geographic_elements) = 'string' THEN geographic_elements::text
                    WHEN jsonb_typeof(geographic_elements) = 'object' THEN
                        COALESCE(
                            geographic_elements->>'name',
                            geographic_elements->>'code',
                            -- Fallback if neither name nor code exists in the object
                            geographic_elements::text
                        )
                    ELSE geographic_elements::text -- Fallback for other types
                END AS location_identifier,
                COUNT(*) AS count
            FROM captured_information,
            jsonb_array_elements(geographic_focus::jsonb) AS geographic_elements
            WHERE captured_information.geographic_focus IS NOT NULL
              AND jsonb_array_length(captured_information.geographic_focus::jsonb) > 0
              AND captured_information.date_captured BETWEEN ? AND ?
              " . ($this->serviceId ? "AND captured_information.service_id = ?" : "") . "
            GROUP BY location_identifier
            -- Optionally, order by count descending and limit if you only want top N
            -- ORDER BY count DESC
            -- LIMIT 100
        ";

        $bindings = [$start, $end];
        if ($this->serviceId) {
            $bindings[] = $this->serviceId;
        }

        try {
            $aggregatedResults = DB::select($rawAggregationQuery, $bindings);
        } catch (\Exception $e) {
            Log::error('GeographicMap: Error running aggregation query', [
                'exception' => $e,
                'query' => $rawAggregationQuery,
                'bindings' => $bindings
            ]);
            $this->mapData = []; // Or handle error gracefully
            $this->dispatch('geographicMapDataUpdated', $this->mapData);
            return;
        }

        if (empty($aggregatedResults)) {
            $this->mapData = [];
            Cache::put($mapDataCacheKey, $this->mapData, now()->addMinutes($this->cacheDurationMinutes));
            $this->dispatch('geographicMapDataUpdated', $this->mapData);
            return;
        }

        // 2. Extract unique location identifiers for lookup
        $locationIdentifiers = array_column($aggregatedResults, 'location_identifier');
        // Remove potential quotes from JSON strings if they were stored with quotes
        $locationIdentifiers = array_map(fn($id) => trim($id, '"'), $locationIdentifiers);
        // Remove empty identifiers if any slipped through
        $locationIdentifiers = array_filter($locationIdentifiers, fn($id) => !empty($id));
        $uniqueIdentifiers = array_unique(array_values($locationIdentifiers)); // Re-index

        if (empty($uniqueIdentifiers)) {
            $this->mapData = [];
            Cache::put($mapDataCacheKey, $this->mapData, now()->addMinutes($this->cacheDurationMinutes));
            $this->dispatch('geographicMapDataUpdated', $this->mapData);
            return;
        }

        // 3. Lookup geographic data for all unique identifiers in one query
        // Normalize identifiers for DB lookup (assuming DB stores names/codes lowercased or you have a normalized column)
        // This example assumes GeographicFocus has 'name' and 'code' columns and you match against them.
        // You might need a more complex query or normalization logic.
        $geoDataQuery = GeographicFocus::select('id', 'name', 'code', 'latitude', 'longitude')
            ->where(function ($query) use ($uniqueIdentifiers) {
                // Match by code (assuming codes are unique or you prioritize them)
                $query->whereIn('code', $uniqueIdentifiers)
                    ->orWhereIn('name', $uniqueIdentifiers); // Or match by name
                // Add more OR conditions if you match by other fields (e.g., ISO codes)
            });
        // If you have a normalized column (e.g., 'normalized_name' or 'search_key'), it's better:
        // $normalizedIdentifiers = array_map('mb_strtolower', $uniqueIdentifiers);
        // $geoDataQuery = GeographicFocus::select('id', 'name', 'latitude', 'longitude')
        //     ->whereIn('normalized_name', $normalizedIdentifiers);

        $geoDataResults = $geoDataQuery->get();
        $geoLookup = [];
        foreach ($geoDataResults as $geoItem) {
            // Index by code and name for lookup. Adjust keys as needed.
            if ($geoItem->code) {
                $geoLookup[mb_strtolower($geoItem->code)] = $geoItem;
            }
            if ($geoItem->name) {
                $geoLookup[mb_strtolower($geoItem->name)] = $geoItem;
            }
            // Add other potential keys if needed
        }

        // 4. Combine aggregated counts with geographic data
        $locations = [];
        foreach ($aggregatedResults as $result) {
            $rawIdentifier = trim($result->location_identifier, '"'); // Clean identifier
            $count = (int) $result->count;
            $normalizedIdentifier = mb_strtolower($rawIdentifier);

            $geoRecord = $geoLookup[$normalizedIdentifier] ?? null;

            if (!$geoRecord || $geoRecord->latitude === null || $geoRecord->longitude === null) {
                // Log::debug("GeographicMap: No geographic data found or incomplete for identifier", ['identifier' => $rawIdentifier]);
                continue; // Skip if no geo data or incomplete
            }

            $lat = $geoRecord->latitude;
            $lng = $geoRecord->longitude;
            $key = "$lat,$lng"; // Unique key for location

            if (!isset($locations[$key])) {
                $locations[$key] = [
                    'name' => $geoRecord->name ?? $rawIdentifier, // Use name from DB or raw identifier
                    'lat' => $lat,
                    'lng' => $lng,
                    'count' => 0,
                ];
            }
            $locations[$key]['count'] += $count; // Add the count from aggregation
        }

        $this->mapData = array_values($locations); // Convert to indexed array

        // --- End Optimized Data Loading ---

        // Cache the final map data
        Cache::put($mapDataCacheKey, $this->mapData, now()->addMinutes($this->cacheDurationMinutes));

        $this->dispatch('geographicMapDataUpdated', $this->mapData);
    }

    // Keep the getGeographicFocusLookup method if other components still use it,
    // or remove it if this optimized version is the only way map data is loaded now.
    // For now, we'll keep it but note it's not used in the optimized loadMapData.
    /**
     * Loads and caches GeographicFocus data for fast lookups (legacy or shared use).
     * @deprecated This method is not used by the optimized loadMapData but kept for potential other uses.
     * @return array
     */
    private function getGeographicFocusLookup(): array
    {
        $cacheKey = 'geographic_focus_lookup_data';
        return Cache::remember($cacheKey, now()->addMinutes($this->geoLookupCacheDurationMinutes), function () {
            $lookup = [];
            $geographicFocusRecords = GeographicFocus::all(['id', 'name', 'code', 'latitude', 'longitude']);

            foreach ($geographicFocusRecords as $item) {
                if ($item->code) {
                    $lookup['code_' . mb_strtolower($item->code)] = [
                        'name' => $item->name,
                        'lat' => $item->latitude,
                        'lng' => $item->longitude,
                    ];
                }
                if ($item->name) {
                    $lookup['name_' . mb_strtolower($item->name)] = [
                        'name' => $item->name,
                        'lat' => $item->latitude,
                        'lng' => $item->longitude,
                    ];
                }
            }
            return $lookup;
        });
    }

    public function render()
    {
        return view('livewire.dashboard.widgets.geographic-map', [
            'mapData' => $this->mapData,
        ]);
    }
}
