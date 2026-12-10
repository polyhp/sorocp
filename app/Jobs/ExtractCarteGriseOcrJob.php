<?php

namespace App\Jobs;

use App\Services\CarteGriseOcrService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ExtractCarteGriseOcrJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 25;

    public function __construct(
        public readonly string $ocrToken,
        public readonly string $storagePath,
        public readonly string $disk = 'local',
        public readonly string $mimeType = 'image/jpeg',
        public readonly ?int $userId = null,
    ) {}

    public function handle(CarteGriseOcrService $ocrService): void
    {
        try {
            if (! Storage::disk($this->disk)->exists($this->storagePath)) {
                CarteGriseOcrService::putJobState($this->ocrToken, [
                    'status' => 'failed',
                    'immatriculation' => null,
                    'numero_chassis' => null,
                    'cached' => false,
                    'message' => 'Fichier image introuvable pour la lecture OCR. Saisissez les champs manuellement.',
                ]);

                return;
            }

            $bytes = Storage::disk($this->disk)->get($this->storagePath);

            if (! is_string($bytes) || $bytes === '') {
                CarteGriseOcrService::putJobState($this->ocrToken, [
                    'status' => 'failed',
                    'immatriculation' => null,
                    'numero_chassis' => null,
                    'cached' => false,
                    'message' => 'Image illisible pour l\'OCR. Saisissez les champs manuellement.',
                ]);

                return;
            }

            $result = $ocrService->extractFromImageBytes($bytes, $this->mimeType, $this->userId);

            CarteGriseOcrService::putJobState($this->ocrToken, $result);
        } finally {
            if (str_starts_with($this->storagePath, 'ocr-temp/')) {
                Storage::disk($this->disk)->delete($this->storagePath);
            }
        }
    }

    public function failed(?Throwable $exception): void
    {
        if (str_starts_with($this->storagePath, 'ocr-temp/')) {
            Storage::disk($this->disk)->delete($this->storagePath);
        }

        CarteGriseOcrService::putJobState($this->ocrToken, [
            'status' => 'failed',
            'immatriculation' => null,
            'numero_chassis' => null,
            'cached' => false,
            'message' => 'L\'analyse OCR a expiré ou échoué. Le formulaire reste entièrement utilisable manuellement.',
        ]);
    }
}
