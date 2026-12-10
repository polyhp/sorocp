<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Dossier;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

class PdfMergeService
{
    /**
     * Merge all active PDF and image documents of a dossier into a single downloadable PDF.
     *
     * @return array{path: string, filename: string, size: int, documents_count: int}
     */
    public function mergeDossier(Dossier $dossier): array
    {
        $dossier->loadMissing(['client', 'motoThermiq', 'motoElectrique', 'contractType', 'activeDocuments']);

        $disk = (string) config('soroc.documents.disk', 'local');
        $tempDir = storage_path('app/tmp-merge/'.Str::uuid()->toString());
        if (! is_dir($tempDir) && ! mkdir($tempDir, 0775, true) && ! is_dir($tempDir)) {
            throw new RuntimeException('Impossible de créer le répertoire temporaire de fusion PDF.');
        }

        $partFiles = [];

        try {
            // Page de garde récapitulative du dossier
            $coverBinary = Pdf::loadView('pdf.dossier-cover', [
                'dossier' => $dossier,
                'generatedAt' => now(),
            ])->setPaper('a4', 'portrait')->output();

            $coverPath = $tempDir.'/000-cover.pdf';
            if (file_put_contents($coverPath, $coverBinary) === false) {
                throw new RuntimeException('Impossible de préparer la page de garde du dossier.');
            }
            $partFiles[] = $coverPath;

            $index = 1;
            foreach ($dossier->activeDocuments->sortBy('id') as $doc) {
                if (! Storage::disk($disk)->exists($doc->chemin_prive)) {
                    throw new RuntimeException("Le document {$doc->type->label()} est introuvable dans le stockage.");
                }

                $raw = Storage::disk($disk)->get($doc->chemin_prive);
                if (! is_string($raw) || $raw === '') {
                    throw new RuntimeException("Le document {$doc->type->label()} est vide ou illisible.");
                }

                $partPath = sprintf('%s/%03d-%s.pdf', $tempDir, $index++, Str::slug($doc->type->value));

                if (strtolower((string) $doc->format) === 'pdf') {
                    if (file_put_contents($partPath, $raw) === false) {
                        throw new RuntimeException("Impossible de préparer le document {$doc->type->label()}.");
                    }
                    $partFiles[] = $partPath;
                } else {
                    $mime = Storage::disk($disk)->mimeType($doc->chemin_prive) ?: 'image/webp';
                    $imgPdf = $this->renderImageAsPdfPage($doc, $raw, $mime);
                    if (file_put_contents($partPath, $imgPdf) === false) {
                        throw new RuntimeException("Impossible de préparer l'image {$doc->type->label()}.");
                    }
                    $partFiles[] = $partPath;
                }
            }

            $mergedBinary = $this->mergePdfFilesWithGhostscript($partFiles, $tempDir);

            $relativePath = "merged-dossiers/{$dossier->id}/".Str::uuid()->toString().'.pdf';
            if (! Storage::disk($disk)->put($relativePath, $mergedBinary)) {
                throw new RuntimeException('Impossible d’enregistrer le dossier PDF fusionné.');
            }

            return [
                'path' => $relativePath,
                'filename' => Str::slug('dossier-complet-'.$dossier->numero).'.pdf',
                'size' => strlen($mergedBinary),
                'documents_count' => $dossier->activeDocuments->count(),
            ];
        } finally {
            foreach (glob($tempDir.'/*') ?: [] as $tmpFile) {
                @unlink($tmpFile);
            }
            @rmdir($tempDir);
        }
    }

    private function renderImageAsPdfPage(Document $doc, string $rawBytes, string $mime): string
    {
        try {
            $dataUri = 'data:'.$mime.';base64,'.base64_encode($rawBytes);
            $label = e($doc->type->label());
            $html = <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><style>
body { font-family: DejaVu Sans, sans-serif; margin: 24px; text-align: center; }
h3 { font-size: 13px; color: #005235; border-bottom: 1px solid #d1d5db; padding-bottom: 6px; margin-bottom: 14px; }
img { max-width: 100%; max-height: 680px; border: 1px solid #d1d5db; }
</style></head>
<body>
<h3>Pièce justificative : {$label} (v{$doc->version})</h3>
<img src="{$dataUri}" alt="{$label}">
</body>
</html>
HTML;

            return Pdf::loadHTML($html)->setPaper('a4', 'portrait')->output();
        } catch (\Throwable $exception) {
            throw new RuntimeException("Impossible de convertir l'image {$doc->type->label()} en PDF.", previous: $exception);
        }
    }

    /**
     * @param  array<int, string>  $pdfPaths
     */
    private function mergePdfFilesWithGhostscript(array $pdfPaths, string $tempDir): string
    {
        if (count($pdfPaths) === 1 && is_file($pdfPaths[0])) {
            $content = file_get_contents($pdfPaths[0]);
            if (! is_string($content) || $content === '') {
                throw new RuntimeException('La page de garde PDF est vide ou illisible.');
            }

            return $content;
        }

        $outputPath = $tempDir.'/merged-output.pdf';
        $gsBinary = is_executable('/usr/bin/gs') ? '/usr/bin/gs' : 'gs';

        $args = array_merge([
            $gsBinary,
            '-dBATCH',
            '-dNOPAUSE',
            '-q',
            '-sDEVICE=pdfwrite',
            "-sOutputFile={$outputPath}",
        ], $pdfPaths);

        $process = new Process($args);
        $process->setTimeout(60);
        $process->run();

        if (! $process->isSuccessful()) {
            $details = trim($process->getErrorOutput() ?: $process->getOutput());
            throw new RuntimeException('Ghostscript n’a pas pu fusionner les documents'.($details !== '' ? ': '.Str::limit($details, 400) : '.'));
        }

        if (! is_file($outputPath)) {
            throw new RuntimeException('La fusion PDF n’a produit aucun fichier.');
        }

        $content = file_get_contents($outputPath);
        if (! is_string($content) || $content === '') {
            throw new RuntimeException('Le fichier PDF fusionné est vide ou illisible.');
        }

        return $content;
    }
}
