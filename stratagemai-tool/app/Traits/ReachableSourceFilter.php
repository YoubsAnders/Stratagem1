<?php

namespace App\Traits;

use App\Models\Source;
use Illuminate\Database\Eloquent\Collection;
use Carbon\Carbon;

trait ReachableSourceFilter
{
    /**
     * Filter sources to only include reachable ones that have been checked recently
     *
     * @param Collection $sources
     * @param int $minutesThreshold
     * @return Collection
     */
    protected function filterReachableSources(Collection $sources, int $minutesThreshold = 1440): Collection
    {
        return $sources->filter(function ($source) use ($minutesThreshold) {
            // Source must be active
            if (!$source->is_active) {
                return false;
            }

            // Source must be reachable
            if (!$source->is_reachable) {
                return false;
            }

            // If source has never been checked for reachability, allow it (temporary fix)
            if (!$source->last_reachability_check) {
                return true;
            }

            // Source must have been checked within the threshold
            $lastCheck = Carbon::parse($source->last_reachability_check);
            $threshold = now()->subMinutes($minutesThreshold);

            return $lastCheck->gte($threshold);
        });
    }

    /**
     * Filter sources and add reachability metadata
     *
     * @param Collection $sources
     * @param int $minutesThreshold
     * @return Collection
     */
    protected function filterAndEnrichReachableSources(Collection $sources, int $minutesThreshold = 30): Collection
    {
        $filteredSources = $this->filterReachableSources($sources, $minutesThreshold);

        // Add reachability metadata to each source
        return $filteredSources->map(function ($source) {
            $source->reachability_metadata = [
                'is_reachable' => $source->is_reachable,
                'last_reachability_check' => $source->last_reachability_check ? $source->last_reachability_check->toISOString() : null,
                'reachability_error' => $source->reachability_error,
                'check_age_minutes' => $source->last_reachability_check ? now()->diffInMinutes($source->last_reachability_check) : null,
            ];

            return $source;
        });
    }

    /**
     * Get reachability statistics for sources
     *
     * @param Collection $sources
     * @return array
     */
    protected function getSourceReachabilityStats(Collection $sources): array
    {
        $total = $sources->count();
        $reachable = $sources->where('is_reachable', true)->count();
        $unreachable = $sources->where('is_reachable', false)->count();
        $unchecked = $sources->whereNull('last_reachability_check')->count();
        $stale = $sources->filter(function ($source) {
            if (!$source->last_reachability_check) return false;
            return now()->diffInMinutes($source->last_reachability_check) > 30;
        })->count();

        return [
            'total_sources' => $total,
            'reachable_sources' => $reachable,
            'unreachable_sources' => $unreachable,
            'unchecked_sources' => $unchecked,
            'stale_sources' => $stale,
            'success_rate' => $total > 0 ? round(($reachable / $total) * 100, 1) : 0,
            'filtered_sources' => $this->filterReachableSources($sources)->count(),
        ];
    }

    /**
     * Log source reachability filtering results
     *
     * @param string $context
     * @param array $stats
     * @param int $originalCount
     * @return void
     */
    protected function logSourceFiltering(string $context, array $stats, int $originalCount): void
    {
        // Handle both standard reachability stats and custom stats
        $filteredCount = $stats['filtered_sources'] ?? $stats['filtered_category_sources'] ?? $stats['filtered_direct_sources'] ?? 0;
        $filteredOut = $originalCount - $filteredCount;

        \Log::info("Source reachability filtering for {$context}", [
            'context' => $context,
            'original_count' => $originalCount,
            'filtered_count' => $filteredCount,
            'filtered_out' => $filteredOut,
            'stats' => $stats,
        ]);

        if ($filteredOut > 0) {
            // Log additional details if available
            $unreachable = $stats['unreachable_sources'] ?? 0;
            $unchecked = $stats['unchecked_sources'] ?? 0;
            $stale = $stats['stale_sources'] ?? 0;
            
            \Log::info("Filtered out {$filteredOut} sources due to reachability issues", [
                'context' => $context,
                'unreachable' => $unreachable,
                'unchecked' => $unchecked,
                'stale' => $stale,
            ]);
        }
    }
}
