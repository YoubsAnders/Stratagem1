<?php

namespace App\Jobs;

use App\Models\Report;
use Illuminate\Support\Str;
use App\Exports\ReportExport;
use Illuminate\Bus\Queueable;
use Spatie\Browsershot\Browsershot;
use Illuminate\Support\Facades\File;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class GenerateReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 120;

    public function __construct(public Report $report) {}

    public function handle()
    {
        try {
            $this->report->update(['status' => 'processing']);

            $data = $this->getReportData();

            match ($this->report->format) {
                'pdf' => $this->generatePdf($data),
                'excel', 'csv' => $this->generateExcel($data),
                'json' => $this->generateJson($data),
                default => throw new \Exception("Unsupported format: {$this->report->format}")
            };

            $this->report->update([
                'status' => 'completed',
                'completed_at' => now(),
                'metadata' => [
                    'data_source' => $data['metadata']['data_source'] ?? null,
                    'generation_time' => now()->diffInSeconds($this->report->updated_at)
                ]
            ]);
        } catch (\Exception $e) {
            $this->report->update([
                'status' => 'failed',
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    protected function generatePdf(array $data)
    {
        $view = 'livewire.admin.reports.templates.' . $this->report->type;

        if (!view()->exists($view)) {
            $view = 'livewire.admin.reports.templates.default';
        }

        $html = view($view, [
            'data' => $data,
            'report' => $this->report
        ])->render();


        $path = time() . '_' . Str::random(15).'_'.$this->report->id . '.pdf';

        try {
            $browsershot = new Browsershot();

            $browsershot->html($html)
                ->useHttpServer()
                ->setNodeBinary('/opt/homebrew/bin/node')
                ->setNpmBinary('/opt/homebrew/bin/npm')
                ->setEnvironmentOptions(['NODE_PATH' => '/opt/homebrew/lib/node_modules'])
                ->waitUntilNetworkIdle()
                ->timeout(120)
                ->format('A4')
                ->margins(15, 15, 15, 15)
                ->showBackground()
                ->save(Storage::disk('reports')->path($path));

            $this->report->update(['file_path' => $path]);
            
            \Log::info('PDF generated successfully: ' . $path);
        } catch (\Exception $e) {
            \Log::error('PDF generation failed: ' . $e->getMessage());
            throw $e;
        }
    }
    protected function generateExcel(array $data)
    {
        $extension = $this->report->format;
        $path = time() . '_' . Str::random(15) . '_' . $this->report->id .'.'. $extension;

        $export = new ReportExport($data, $this->report->type);

        \Maatwebsite\Excel\Facades\Excel::store(
            $export,
            $path,
            'reports',
            $this->getWriterType($extension),
            [
                'disk' => 'reports',
                'visibility' => 'public',
                'report' => true,
            ]
        );

        $this->report->update(['file_path' => $path]);
    }

    protected function generateJson(array $data)
    {
        $path = time() . '_' . Str::random(15) . '_' . $this->report->id . '.json';
        Storage::put($path, json_encode($data, JSON_PRETTY_PRINT), 'reports');

        $this->report->update([
            'file_path' => $path,
            'data' => $data
        ]);
    }

    protected function getWriterType(string $extension): string
    {
        return match ($extension) {
            'xlsx' => \Maatwebsite\Excel\Excel::XLSX,
            'csv' => \Maatwebsite\Excel\Excel::CSV,
            'ods' => \Maatwebsite\Excel\Excel::ODS,
            default => \Maatwebsite\Excel\Excel::XLSX,
        };
    }

    protected function getReportData(): array
    {
        $forceRaw = $this->report->force_raw_data ?? false;
        $cacheTtl = $this->report->cache_ttl ?? config('reports.default_cache_ttl', 3600);

        $reportDataService = new \App\Services\Reports\ReportDataService(
            report: $this->report,
            forceRawData: $forceRaw,
            cacheTtl: $cacheTtl
        );

        return $reportDataService->getReportData();
    }
}
