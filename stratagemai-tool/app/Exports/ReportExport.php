<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReportExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths, WithTitle
{
    protected $data;
    protected $type;
    protected $title;

    public function __construct($data, $type, $title = 'Report')
    {
        $this->data = $data;
        $this->type = $type;
        $this->title = $title;
    }

    public function collection()
    {
        return collect($this->data['data'] ?? $this->data);
    }

    public function headings(): array
    {
        return match ($this->type) {
            'competitive_analysis' => [
                'Competitor',
                'Mentions',
                'Avg. Sentiment',
                'Positive',
                'Neutral',
                'Negative',
                'Content Types'
            ],
            'sentiment_analysis' => [
                'Date',
                'Positive',
                'Negative',
                'Neutral',
                'Total',
                'Avg. Sentiment'
            ],
            'volume_trends' => [
                'Date',
                'Mentions',
                'Avg. Sentiment',
                'Content Type',
                'Source'
            ],
            'content_breakdown' => [
                'Content Type',
                'Count',
                'Percentage',
                'Avg. Sentiment',
                'Top Source'
            ],
            default => array_keys($this->collection()->first() ?? [])
        };
    }

    public function map($row): array
    {
        return match ($this->type) {
            'competitive_analysis' => [
                $row['name'] ?? $row['competitor'] ?? 'N/A',
                $row['total_mentions'] ?? $row['mentions'] ?? 0,
                $row['average_sentiment'] ?? $row['avg_sentiment'] ?? 0,
                $row['sentiment_distribution']['positive'] ?? $row['positive'] ?? 0,
                $row['sentiment_distribution']['neutral'] ?? $row['neutral'] ?? 0,
                $row['sentiment_distribution']['negative'] ?? $row['negative'] ?? 0,
                implode(', ', array_keys($row['content_types'] ?? []))
            ],
            'sentiment_analysis' => [
                $row['date'] ?? 'N/A',
                $row['positive'] ?? 0,
                $row['negative'] ?? 0,
                $row['neutral'] ?? 0,
                $row['total'] ?? 0,
                $row['average_sentiment'] ?? 0
            ],
            'volume_trends' => [
                $row['date'] ?? 'N/A',
                $row['value'] ?? $row['count'] ?? 0,
                $row['average_sentiment'] ?? 0,
                $row['content_type'] ?? 'All',
                $row['source'] ?? 'All'
            ],
            'content_breakdown' => [
                $row['content_type'] ?? 'N/A',
                $row['count'] ?? 0,
                ($row['count'] / ($this->data['total_mentions'] ?? 1)) * 100,
                $row['average_sentiment'] ?? 0,
                collect($row['sources'] ?? [])->sortDesc()->keys()->first() ?? 'N/A'
            ],
            default => is_array($row) ? array_values($row) : $row->toArray()
        };
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Header row
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '3490DC']]
            ],
            // Sentiment columns coloring
            'D' => [
                'font' => ['color' => ['rgb' => '28A745']] // Positive - green
            ],
            'F' => [
                'font' => ['color' => ['rgb' => 'DC3545']] // Negative - red
            ],
            // Auto-filter
            'A1:' . $sheet->getHighestColumn() . '1' => [
                'autoFilter' => true
            ]
        ];
    }

    public function columnWidths(): array
    {
        return match ($this->type) {
            'competitive_analysis' => [
                'A' => 25, // Competitor
                'B' => 15, // Mentions
                'C' => 20, // Avg. Sentiment
                'D' => 15, // Positive
                'E' => 15, // Neutral
                'F' => 15, // Negative
                'G' => 30  // Content Types
            ],
            'sentiment_analysis' => [
                'A' => 20, // Date
                'B' => 15,  // Positive
                'C' => 15,  // Negative
                'D' => 15,  // Neutral
                'E' => 15,  // Total
                'F' => 20   // Avg. Sentiment
            ],
            default => [
                'A' => 25,
                'B' => 15,
                'C' => 15,
                'D' => 20,
                'E' => 20,
                'F' => 15
            ]
        };
    }

    public function title(): string
    {
        return substr(str_replace(['/', '\\', '?', '*', '[', ']'], '', $this->title), 0, 31);
    }

    public function prepareRows($rows)
    {
        return array_map(function ($row) {
            // Format dates if present
            if (isset($row['date'])) {
                $row['date'] = is_string($row['date']) ? $row['date'] : $row['date']->format('Y-m-d');
            }
            // Ensure numeric values
            foreach (['positive', 'negative', 'neutral', 'total', 'average_sentiment'] as $key) {
                if (isset($row[$key])) {
                    $row[$key] = is_numeric($row[$key]) ? round($row[$key], 2) : 0;
                }
            }
            return $row;
        }, $rows);
    }
}
