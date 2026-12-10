<?php

namespace App\Jobs;

use App\Models\Document;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;

class GenerateDocumentThumbnailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(
        public readonly int $documentId,
    ) {}

    public static function thumbnailPath(Document $document): string
    {
        return "thumbnails/{$document->dossier_id}/{$document->id}.webp";
    }

    public function handle(): void
    {
        $document = Document::query()->find($this->documentId);

        if (! $document || strtolower((string) $document->format) === 'pdf') {
            return;
        }

        $disk = (string) config('soroc.documents.disk', 'local');

        if (! Storage::disk($disk)->exists($document->chemin_prive)) {
            return;
        }

        $raw = Storage::disk($disk)->get($document->chemin_prive);

        if (! is_string($raw) || $raw === '') {
            return;
        }

        $manager = ImageManager::usingDriver(Driver::class);
        $image = $manager->decodeBinary($raw);
        $image->scaleDown(width: 480, height: 480);

        $thumbPayload = $image->encode(new WebpEncoder(quality: 76, strip: true))->toString();

        Storage::disk($disk)->put(self::thumbnailPath($document), $thumbPayload);
    }
}
