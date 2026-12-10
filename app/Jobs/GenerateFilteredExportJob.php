<?php

namespace App\Jobs;

use App\Models\GeneratedExport;
use App\Notifications\ExportReadyNotification;
use App\Services\FilteredExportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class GenerateFilteredExportJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(
        public readonly int $exportId,
    ) {}

    public function handle(FilteredExportService $exportService): void
    {
        $export = GeneratedExport::query()->with('user')->find($this->exportId);

        if (! $export) {
            return;
        }

        if (! $export->user) {
            $export->update([
                'status' => 'failed',
                'error_message' => 'Le compte à l’origine de cet export n’est plus disponible.',
            ]);

            return;
        }

        $disk = (string) config('soroc.documents.disk', 'local');
        $relativePath = null;

        try {
            $result = $exportService->renderBinary(
                $export->domain,
                $export->format,
                $export->filters ?? [],
                $export->user
            );

            $ext = $result['ext'];
            $relativePath = 'exports/'.$export->user_id.'/'.Str::uuid()->toString().".{$ext}";

            if (! Storage::disk($disk)->put($relativePath, $result['binary'])) {
                throw new \RuntimeException('Le fichier exporté n’a pas pu être enregistré.');
            }

            $filename = Str::slug("soroc-{$export->domain}-".now()->format('Ymd-His')).".{$ext}";

            $export->update([
                'status' => 'ready',
                'file_path' => $relativePath,
                'filename' => $filename,
                'row_count' => $result['row_count'],
                'error_message' => null,
            ]);
        } catch (Throwable $exception) {
            if ($relativePath !== null) {
                Storage::disk($disk)->delete($relativePath);
            }

            $export->update([
                'status' => 'failed',
                'error_message' => Str::limit($exception->getMessage(), 480),
            ]);

            throw $exception;
        }

        activity('exports')
            ->causedBy($export->user)
            ->event('export_generated')
            ->withProperties([
                'export_id' => $export->id,
                'domain' => $export->domain,
                'format' => $export->format,
                'row_count' => $result['row_count'],
                'filters' => $export->filters,
            ])
            ->log("Export {$export->domain} ({$ext}) généré : {$result['row_count']} lignes");

        $export->user->notify(new ExportReadyNotification($export->fresh()));
    }

    public function failed(?Throwable $exception): void
    {
        GeneratedExport::query()->whereKey($this->exportId)->update([
            'status' => 'failed',
            'error_message' => Str::limit($exception?->getMessage() ?? 'Erreur lors de la génération de l\'export.', 480),
        ]);
    }
}
