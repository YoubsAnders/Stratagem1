<?php

namespace App\Services\Reports;

use App\Models\HistoricalAggregate;
use App\Models\CapturedInformation;
use Illuminate\Support\Facades\Cache;
use App\Exceptions\ReportGenerationException;
use Carbon\Carbon;

class ReportDataService
{
    protected $report;
    protected $forceRawData;
    protected $cacheTtl;

    public function __construct($report, bool $forceRawData = false, int $cacheTtl = 3600)
    {
        $this->report = $report;
        $this->forceRawData = $forceRawData;
        $this->cacheTtl = $cacheTtl;
    }

    public function getReportData()
    {
        $cacheKey = $this->generateCacheKey();

        if (config('reports.cache_enabled') && !$this->forceRawData) {
            $cachedData = Cache::get($cacheKey);
            if ($cachedData !== null) {
                $cachedData['metadata']['data_source'] = 'cached';
                return $cachedData;
            }
        }

        if (!$this->forceRawData) {
            try {
                $historicalData = $this->getHistoricalData();

                if ($this->isHistoricalDataComplete($historicalData)) {
                    $formattedData = $this->formatDataFromHistorical($historicalData);
                    $formattedData['metadata']['data_source'] = 'historical_aggregates';

                    if (config('reports.cache_enabled')) {
                        Cache::put($cacheKey, $formattedData, $this->cacheTtl);
                    }

                    return $formattedData;
                }
            } catch (\Exception $e) {
                report($e);
            }
        }

        try {
            $rawData = $this->getDataFromRaw();
            $formattedData = $this->formatDataFromRaw($rawData);
            $formattedData['metadata']['data_source'] = 'raw_data';

            if (config('reports.cache_enabled')) {
                Cache::put($cacheKey, $formattedData, $this->cacheTtl);
            }

            return $formattedData;
        } catch (\Exception $e) {
            throw new ReportGenerationException("Failed to generate report data: " . $e->getMessage(), 0, $e);
        }
    }

    protected function generateCacheKey(): string
    {
        $paramsHash = $this->report->parameters ? md5(json_encode($this->report->parameters)) : 'no_params';
        return sprintf(
            'report_%s_%s_%s_%s_%s',
            $this->report->id,
            $this->report->type,
            $paramsHash,
            $this->report->period_start->timestamp,
            $this->report->period_end->timestamp
        );
    }

    protected function getHistoricalData()
    {
        $query = HistoricalAggregate::query()
            ->where('period_start', '>=', $this->report->period_start)
            ->where('period_end', '<=', $this->report->period_end)
            ->orderBy('period_start');

        if ($this->report->parameters) {
            if (!empty($this->report->parameters['monitorable_id'])) {
                $query->where('monitorable_id', $this->report->parameters['monitorable_id']);
            }
            if (!empty($this->report->parameters['monitorable_type'])) {
                $query->where('monitorable_type', $this->report->parameters['monitorable_type']);
            }
            if (!empty($this->report->parameters['content_type'])) {
                $query->whereJsonContains('additional_metrics->content_types', $this->report->parameters['content_type']);
            }
            if (!empty($this->report->parameters['period_type'])) {
                $query->where('period_type', $this->report->parameters['period_type']);
            }
        }

        return $query->get();
    }

    protected function isHistoricalDataComplete($data): bool
    {
        if ($data->isEmpty()) {
            return false;
        }

        // Check if we have data for the entire requested period
        $expectedDays = $this->report->period_start->diffInDays($this->report->period_end);
        $actualDays = $data->unique('period_start')->count();

        if ($actualDays < ($expectedDays * 0.8)) { // Require at least 80% coverage
            return false;
        }

        // Type-specific completeness checks
        return match ($this->report->type) {
            'sentiment_analysis' => $data->where('metric_type', 'sentiment_score')->isNotEmpty(),
            'competitive_analysis' => $data->where('monitorable_type', 'competitor')->isNotEmpty(),
            'volume_trends' => $data->where('metric_type', 'mention_count')->isNotEmpty(),
            default => true
        };
    }

    protected function getDataFromRaw()
    {
        $query = CapturedInformation::query()
            ->whereBetween('date_captured', [
                $this->report->period_start,
                $this->report->period_end
            ])
            ->where('is_processed', true);

        if ($this->report->parameters) {
            if (!empty($this->report->parameters['monitorable_id'])) {
                $query->where('monitorable_id', $this->report->parameters['monitorable_id']);
            }
            if (!empty($this->report->parameters['monitorable_type'])) {
                $query->where('monitorable_type', $this->report->parameters['monitorable_type']);
            }
            if (!empty($this->report->parameters['search'])) {
                $query->where(function ($q) {
                    $q->where('summary', 'like', '%' . $this->report->parameters['search'] . '%')
                        ->orWhere('title', 'like', '%' . $this->report->parameters['search'] . '%');
                });
            }
            if (!empty($this->report->parameters['content_type'])) {
                $query->where('content_type', $this->report->parameters['content_type']);
            }
            if (!empty($this->report->parameters['sentiment'])) {
                $query->where('sentiment', $this->report->parameters['sentiment']);
            }
            if (!empty($this->report->parameters['language'])) {
                $query->where('language', $this->report->parameters['language']);
            }
        }

        return $query->get();
    }

    protected function formatDataFromHistorical($historicalData)
    {
        $result = match ($this->report->type) {
            'executive_summary' => $this->formatExecutiveSummaryFromHistorical($historicalData),
            'competitive_analysis' => $this->formatCompetitiveAnalysisFromHistorical($historicalData),
            'sentiment_analysis' => $this->formatSentimentAnalysisFromHistorical($historicalData),
            'volume_trends' => $this->formatVolumeTrendsFromHistorical($historicalData),
            'content_breakdown' => $this->formatContentBreakdownFromHistorical($historicalData),
            default => $this->formatDefaultFromHistorical($historicalData)
        };

        $result['metadata'] = [
            'data_points' => $historicalData->sum('data_points'),
            'period_coverage' => $this->calculatePeriodCoverage($historicalData),
            'generated_at' => now()->toDateTimeString()
        ];

        return $result;
    }

    protected function formatDataFromRaw($rawData)
    {
        $result = match ($this->report->type) {
            'executive_summary' => $this->formatExecutiveSummaryFromRaw($rawData),
            'competitive_analysis' => $this->formatCompetitiveAnalysisFromRaw($rawData),
            'sentiment_analysis' => $this->formatSentimentAnalysisFromRaw($rawData),
            'volume_trends' => $this->formatVolumeTrendsFromRaw($rawData),
            'content_breakdown' => $this->formatContentBreakdownFromRaw($rawData),
            default => $this->formatDefaultFromRaw($rawData)
        };

        $result['metadata'] = [
            'data_points' => $rawData->count(),
            'period_coverage' => $this->calculatePeriodCoverage($rawData, 'date_captured'),
            'generated_at' => now()->toDateTimeString()
        ];

        return $result;
    }

    protected function calculatePeriodCoverage($data, $dateField = 'period_start'): float
    {
        $uniqueDays = $data->pluck($dateField)
            ->map(function ($date) {
                return $date instanceof Carbon ? $date->format('Y-m-d') : Carbon::parse($date)->format('Y-m-d');
            })
            ->unique()
            ->count();

        $totalDays = $this->report->period_start->diffInDays($this->report->period_end) + 1;

        return min(1, $uniqueDays / $totalDays);
    }

    // Specific report formatters
    protected function formatExecutiveSummaryFromHistorical($data)
    {
        $mentionData = $data->where('metric_type', 'mention_count');
        $sentimentData = $data->where('metric_type', 'sentiment_score');

        return [
            'stats' => [
                'total_mentions' => $mentionData->sum('metric_value'),
                'average_sentiment' => $sentimentData->avg('metric_value'),
                'sentiment_distribution' => [
                    'positive' => $sentimentData->where('metric_value', '>', 0.2)->sum('data_points'),
                    'neutral' => $sentimentData->whereBetween('metric_value', [-0.2, 0.2])->sum('data_points'),
                    'negative' => $sentimentData->where('metric_value', '<', -0.2)->sum('data_points'),
                ],
                'content_types' => $data->where('metric_type', 'content_type_distribution')
                    ->flatMap(function ($item) {
                        return json_decode($item->additional_metrics->content_types, true);
                    })
                    ->groupBy('content_type')
                    ->map->sum('count'),
            ],
            'trends' => $this->getTimeSeriesFromHistorical($mentionData)
        ];
    }

    protected function formatExecutiveSummaryFromRaw($data)
    {
        return [
            'stats' => [
                'total_mentions' => $data->count(),
                'average_sentiment' => $data->avg('sentiment_score'),
                'sentiment_distribution' => $data->groupBy('sentiment')
                    ->map->count(),
                'content_types' => $data->groupBy('content_type')
                    ->map->count(),
            ],
            'trends' => $this->getTimeSeriesFromRaw($data)
        ];
    }

    protected function formatSentimentAnalysisFromHistorical($data)
    {
        $sentimentData = $data->where('metric_type', 'sentiment_score');

        return [
            'overall_sentiment' => $sentimentData->avg('metric_value'),
            'sentiment_trends' => $this->getTimeSeriesFromHistorical($sentimentData),
            'by_content_type' => $data->where('metric_type', 'sentiment_by_content_type')
                ->flatMap(function ($item) {
                    return collect(json_decode($item->additional_metrics->content_types, true))
                        ->mapWithKeys(function ($val) use ($item) {
                            return [$val['content_type'] => $val['average_sentiment']];
                        });
                })
                ->groupBy(function ($val, $key) {
                    return $key;
                })
                ->map->avg(),
            'by_source' => $data->where('metric_type', 'sentiment_by_source')
                ->flatMap(function ($item) {
                    return collect(json_decode($item->additional_metrics->sources, true))
                        ->mapWithKeys(function ($val) {
                            return [$val['source'] => $val['average_sentiment']];
                        });
                })
                ->groupBy(function ($val, $key) {
                    return $key;
                })
                ->map->avg()
        ];
    }

    protected function formatSentimentAnalysisFromRaw($data)
    {
        return [
            'overall_sentiment' => $data->avg('sentiment_score'),
            'sentiment_trends' => $data->groupBy(function ($item) {
                return $item->date_captured->format('Y-m-d');
            })
                ->map(function ($items) {
                    return [
                        'date' => $items->first()->date_captured->format('Y-m-d'),
                        'value' => $items->avg('sentiment_score'),
                        'count' => $items->count()
                    ];
                })
                ->values(),
            'by_content_type' => $data->groupBy('content_type')
                ->map(function ($items) {
                    return [
                        'average_sentiment' => $items->avg('sentiment_score'),
                        'count' => $items->count()
                    ];
                }),
            'by_source' => $data->groupBy('source')
                ->map(function ($items) {
                    return [
                        'average_sentiment' => $items->avg('sentiment_score'),
                        'count' => $items->count()
                    ];
                })
        ];
    }

    protected function getTimeSeriesFromHistorical($data)
    {
        return $data->groupBy(function ($item) {
            return $item->period_start->format('Y-m-d');
        })
            ->map(function ($items, $date) {
                return [
                    'date' => $date,
                    'value' => $items->sum('metric_value'),
                    'min' => $items->min('min_value'),
                    'max' => $items->max('max_value'),
                    'data_points' => $items->sum('data_points')
                ];
            })
            ->values();
    }

    protected function getTimeSeriesFromRaw($data)
    {
        return $data->groupBy(function ($item) {
            return $item->date_captured->format('Y-m-d');
        })
            ->map(function ($items, $date) {
                return [
                    'date' => $date,
                    'value' => $items->count(),
                    'min' => null,
                    'max' => null,
                    'data_points' => $items->count()
                ];
            })
            ->values();
    }

    protected function formatCompetitiveAnalysisFromHistorical($data)
    {
        $competitorData = $data->where('monitorable_type', 'competitor');
        $mentionData = $competitorData->where('metric_type', 'mention_count');
        $sentimentData = $competitorData->where('metric_type', 'sentiment_score');

        return [
            'competitors' => $mentionData->groupBy('monitorable_id')
                ->map(function ($items, $competitorId) use ($sentimentData) {
                    $competitorSentiment = $sentimentData->where('monitorable_id', $competitorId);

                    return [
                        'total_mentions' => $items->sum('metric_value'),
                        'average_sentiment' => $competitorSentiment->avg('metric_value'),
                        'sentiment_distribution' => [
                            'positive' => $competitorSentiment->where('metric_value', '>', 0.2)->sum('data_points'),
                            'neutral' => $competitorSentiment->whereBetween('metric_value', [-0.2, 0.2])->sum('data_points'),
                            'negative' => $competitorSentiment->where('metric_value', '<', -0.2)->sum('data_points'),
                        ],
                        'trends' => $this->getTimeSeriesFromHistorical($items),
                        'content_types' => $items->first()->additional_metrics['content_types'] ?? []
                    ];
                }),
            'time_period' => [
                'start' => $this->report->period_start->format('Y-m-d'),
                'end' => $this->report->period_end->format('Y-m-d')
            ]
        ];
    }

    protected function formatCompetitiveAnalysisFromRaw($data)
    {
        $competitorData = $data->whereNotNull('monitorable_id')
            ->where('monitorable_type', 'competitor');

        return [
            'competitors' => $competitorData->groupBy('monitorable_id')
                ->map(function ($items) {
                    return [
                        'total_mentions' => $items->count(),
                        'average_sentiment' => $items->avg('sentiment_score'),
                        'sentiment_distribution' => $items->groupBy('sentiment')
                            ->map->count(),
                        'trends' => $this->getTimeSeriesFromRaw($items),
                        'content_types' => $items->groupBy('content_type')
                            ->map->count()
                    ];
                }),
            'time_period' => [
                'start' => $this->report->period_start->format('Y-m-d'),
                'end' => $this->report->period_end->format('Y-m-d')
            ]
        ];
    }

    protected function formatVolumeTrendsFromHistorical($data)
    {
        $mentionData = $data->where('metric_type', 'mention_count');
        $sentimentData = $data->where('metric_type', 'sentiment_score');

        return [
            'total_mentions' => $mentionData->sum('metric_value'),
            'average_sentiment' => $sentimentData->avg('metric_value'),
            'daily_trends' => $this->getTimeSeriesFromHistorical($mentionData),
            'weekly_aggregates' => $this->aggregateByWeek($mentionData),
            'content_type_trends' => $data->where('metric_type', 'content_type_trends')
                ->flatMap(function ($item) {
                    return collect($item->additional_metrics['content_types'] ?? [])
                        ->mapWithKeys(function ($val) use ($item) {
                            return [
                                $val['content_type'] => [
                                    'date' => $item->period_start->format('Y-m-d'),
                                    'count' => $val['count']
                                ]
                            ];
                        });
                })
                ->groupBy(function ($item, $key) {
                    return $key;
                })
                ->map(function ($items) {
                    return $items->sortBy('date')->values();
                })
        ];
    }

    protected function formatVolumeTrendsFromRaw($data)
    {
        return [
            'total_mentions' => $data->count(),
            'average_sentiment' => $data->avg('sentiment_score'),
            'daily_trends' => $this->getTimeSeriesFromRaw($data),
            'weekly_aggregates' => $data->groupBy(function ($item) {
                return $item->date_captured->startOfWeek()->format('Y-m-d');
            })
                ->map(function ($items) {
                    return [
                        'week_start' => $items->first()->date_captured->startOfWeek()->format('Y-m-d'),
                        'count' => $items->count(),
                        'average_sentiment' => $items->avg('sentiment_score')
                    ];
                })
                ->values(),
            'content_type_trends' => $data->groupBy(['content_type', function ($item) {
                return $item->date_captured->format('Y-m-d');
            }])
                ->map(function ($typeGroup) {
                    return $typeGroup->map(function ($dateGroup) {
                        return [
                            'date' => $dateGroup->first()->date_captured->format('Y-m-d'),
                            'count' => $dateGroup->count()
                        ];
                    })->values();
                })
        ];
    }

    protected function formatContentBreakdownFromHistorical($data)
    {
        $contentData = $data->where('metric_type', 'content_type_distribution');

        return [
            'total_mentions' => $contentData->sum('metric_value'),
            'breakdown' => $contentData->flatMap(function ($item) {
                return collect($item->additional_metrics['content_types'] ?? [])
                    ->mapWithKeys(function ($val) {
                        return [$val['content_type'] => $val['count']];
                    });
            })
                ->groupBy(function ($val, $key) {
                    return $key;
                })
                ->map->sum(),
            'sentiment_by_content' => $data->where('metric_type', 'sentiment_by_content_type')
                ->flatMap(function ($item) {
                    return collect($item->additional_metrics['content_types'] ?? [])
                        ->mapWithKeys(function ($val) {
                            return [$val['content_type'] => $val['average_sentiment']];
                        });
                })
                ->groupBy(function ($val, $key) {
                    return $key;
                })
                ->map->avg(),
            'sources_by_content' => $data->where('metric_type', 'sources_by_content_type')
                ->flatMap(function ($item) {
                    return collect($item->additional_metrics['content_types'] ?? [])
                        ->map(function ($contentType) {
                            return [
                                'content_type' => $contentType['content_type'],
                                'sources' => collect($contentType['sources'] ?? [])
                                    ->mapWithKeys(function ($source) {
                                        return [$source['source'] => $source['count']];
                                    })
                            ];
                        });
                })
                ->groupBy('content_type')
                ->map(function ($items) {
                    return $items->flatMap->sources
                        ->groupBy(function ($val, $key) {
                            return $key;
                        })
                        ->map->sum();
                })
        ];
    }

    protected function formatContentBreakdownFromRaw($data)
    {
        return [
            'total_mentions' => $data->count(),
            'breakdown' => $data->groupBy('content_type')
                ->map->count(),
            'sentiment_by_content' => $data->groupBy('content_type')
                ->map(function ($items) {
                    return [
                        'average_sentiment' => $items->avg('sentiment_score'),
                        'sentiment_distribution' => $items->groupBy('sentiment')
                            ->map->count()
                    ];
                }),
            'sources_by_content' => $data->groupBy(['content_type', 'source'])
                ->map(function ($contentGroup) {
                    return $contentGroup->map->count();
                })
        ];
    }

    protected function formatDefaultFromHistorical($data)
    {
        return [
            'metrics' => $data->groupBy('metric_type')
                ->map(function ($items) {
                    return [
                        'total' => $items->sum('metric_value'),
                        'average' => $items->avg('metric_value'),
                        'min' => $items->min('min_value'),
                        'max' => $items->max('max_value'),
                        'data_points' => $items->sum('data_points')
                    ];
                }),
            'time_series' => $data->groupBy('metric_type')
                ->map(function ($items) {
                    return $this->getTimeSeriesFromHistorical($items);
                }),
            'additional_metrics' => $data->pluck('additional_metrics')
                ->filter()
                ->unique()
                ->values()
        ];
    }

    protected function formatDefaultFromRaw($data)
    {
        return [
            'total_items' => $data->count(),
            'content_types' => $data->groupBy('content_type')
                ->map->count(),
            'sources' => $data->groupBy('source')
                ->map->count(),
            'sentiment_distribution' => $data->groupBy('sentiment')
                ->map->count(),
            'languages' => $data->groupBy('language')
                ->map->count(),
            'time_series' => $this->getTimeSeriesFromRaw($data)
        ];
    }

    // Helper method for weekly aggregation
    protected function aggregateByWeek($data)
    {
        return $data->groupBy(function ($item) {
            return $item->period_start->startOfWeek()->format('Y-m-d');
        })
            ->map(function ($items, $weekStart) {
                return [
                    'week_start' => $weekStart,
                    'count' => $items->sum('metric_value'),
                    'min' => $items->min('min_value'),
                    'max' => $items->max('max_value'),
                    'data_points' => $items->sum('data_points')
                ];
            })
            ->values();
    }
}
