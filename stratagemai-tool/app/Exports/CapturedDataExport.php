<?php

namespace App\Exports;

use App\Models\CapturedInformation;
use Illuminate\Support\Facades\Cache;
use Maatwebsite\Excel\Concerns\FromQuery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents; // Import WithEvents
use Maatwebsite\Excel\Events\AfterExport; // Import AfterExport


class CapturedDataExport implements FromQuery, WithHeadings, WithMapping, ShouldQueue, WithEvents
{
    protected array $filters;
    protected $exportId;

    public function __construct(array $filters = [], $exportId = null)
    {
        $this->filters = $filters;
        $this->exportId = $exportId;
    }

    public function query(): \Illuminate\Database\Eloquent\Builder
    {
        $query = CapturedInformation::with(['monitorable'])
            ->when($this->filters['search'], function ($q) {
                $q->where(function ($query) {
                    $query->where('title', 'like', '%' . $this->filters['search'] . '%')
                        ->orWhere('summary', 'like', '%' . $this->filters['search'] . '%')
                        ->orWhere('full_content', 'like', '%' . $this->filters['search'] . '%')
                        ->orWhere('source', 'like', '%' . $this->filters['search'] . '%');
                });
            })
            ->when($this->filters['sourceFilter'], fn($q) => $q->where('source', 'like', '%' . $this->filters['sourceFilter'] . '%'))
            ->when($this->filters['sentimentFilter'], fn($q) => $q->where('sentiment', $this->filters['sentimentFilter']))
            ->when($this->filters['contentTypeFilter'], fn($q) => $q->where('content_type', $this->filters['contentTypeFilter']))
            ->when($this->filters['keywordFilter'], function ($q) {
                $q->whereHas('monitorable', function ($query) {
                    $query->where('monitorable_type', \App\Models\Keyword::class)
                        ->where('monitorable_id', $this->filters['keywordFilter']);
                });
            })
            ->when($this->filters['competitorFilter'], function ($q) {
                $q->whereHas('monitorable', function ($query) {
                    $query->where('monitorable_type', \App\Models\Competitor::class)
                        ->where('monitorable_id', $this->filters['competitorFilter']);
                });
            })
            ->when($this->filters['dateRange'] && $this->filters['dateRange'] !== 'all', function ($q) {
                $q->where('date_captured', '>=', now()->subDays((int)$this->filters['dateRange']));
            })
            ->when($this->filters['serviceFilter'] && $this->filters['isSuperAdmin'], fn($q) => $q->where('service_id', $this->filters['serviceFilter']))
            ->when(!$this->filters['isSuperAdmin'], fn($q) => $q->where('service_id', $this->filters['userServiceId']));

        return $query->orderBy($this->filters['sortBy'] ?? 'date_captured', $this->filters['sortDirection'] ?? 'desc');
    }


    public function headings(): array
    {
        return [
            'ID',
            'Title',
            'Summary',
            'Full Content',
            'Source',
            'Link to Source',
            'Date Published',
            'Date Captured',
            'Sentiment',
            'Sentiment Score',
            'Content Type',
            'Language',
            'Monitorable Type',
            'Monitorable Name/Phrase',
            'Key Entities',
            'Topic Tags',
            'Geographic Focus',
            'Content Hash',
            'Original Content S3 URL',
            'Original Content Excerpt',
            'Is Processed',
            'Service ID',
            'Created At',
            'Updated At',
        ];
    }

    /**
     * @var CapturedInformation $capture
     */
    public function map($capture): array
    {
        return [
            $capture->id,
            $capture->title,
            $capture->summary,
            $capture->full_content,
            $capture->source,
            $capture->link_to_source,
            $capture->date_published,
            $capture->date_captured,
            $capture->sentiment,
            $capture->sentiment_score,
            $capture->content_type,
            $capture->language,
            $capture->monitorable_type ? class_basename($capture->monitorable_type) : null,
            $capture->monitorable ? ($capture->monitorable_type === 'App\\Models\\Competitor' ? $capture->monitorable->name : ($capture->monitorable_type === 'App\\Models\\Keyword' ? $capture->monitorable->phrase : null)) : null,
            $capture->key_entities ? json_encode($capture->key_entities) : null,
            $capture->topic_tags ? json_encode($capture->topic_tags) : null,
            $capture->geographic_focus ? json_encode($capture->geographic_focus) : null,
            $capture->content_hash,
            $capture->original_content_s3_url,
            $capture->original_content_excerpt,
            $capture->is_processed ? 'Yes' : 'No',
            $capture->service_id,
            $capture->created_at,
            $capture->updated_at,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterExport::class => function (AfterExport $event) {
                Cache::put('export_status_' . $this->exportId, [
                    'done' => true,
                    'file_name' => session('export_file_name_' . $this->exportId),
                    'format' => session('export_format_' . $this->exportId),
                ], now()->addMinutes(10)); // Keep cache for 10 mins
            },
        ];
    }
}
