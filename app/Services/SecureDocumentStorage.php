<?php

namespace App\Services;

use App\Contracts\UploadScannerInterface;
use App\Enums\DocumentType;
use App\Jobs\GenerateDocumentThumbnailJob;
use App\Models\Document;
use App\Models\Dossier;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Spatie\Activitylog\ActivityLogStatus;
use Throwable;

class SecureDocumentStorage
{
    /**
     * Allowed image MIME types mapped to canonical extensions.
     *
     * @var array<string, string>
     */
    private const IMAGE_MIME_MAP = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(
        private readonly UploadScannerInterface $scanner = new SignatureUploadScanner,
    ) {}

    /**
     * Validate, scan, sanitize (re-encode & strip EXIF), and store a private document for a dossier.
     * If replacing an existing document, the old document is archived rather than overwritten.
     *
     * @throws ValidationException
     */
    public function storeForDossier(
        Dossier $dossier,
        DocumentType $type,
        UploadedFile $file,
        ?User $actor = null,
        ?Document $replace = null,
        ?string $commentaire = null
    ): Document {
        $maxSizeKb = (int) config('soroc.documents.max_size_kb', 5120);
        $maxBytes = $maxSizeKb * 1024;
        $disk = (string) config('soroc.documents.disk', 'local');

        $realPath = $file->getRealPath();

        if (! $realPath || ! is_file($realPath)) {
            throw ValidationException::withMessages([
                'file' => 'Le fichier téléversé est introuvable ou corrompu.',
            ]);
        }

        $fileSize = filesize($realPath);

        if ($fileSize === false || $fileSize <= 0 || $fileSize > $maxBytes) {
            throw ValidationException::withMessages([
                'file' => "La taille du fichier doit être inférieure à {$maxSizeKb} Ko.",
            ]);
        }

        $detectedMime = $this->detectRealMimeType($realPath);
        $allowedExtension = $this->resolveAllowedExtension($detectedMime, $type);
        $this->scanner->scanOrFail($realPath, $detectedMime);

        $isPdf = $allowedExtension === 'pdf';
        $extension = $isPdf ? 'pdf' : 'webp';

        $payload = $isPdf
            ? $this->readValidatedPdf($realPath)
            : $this->reencodeSanitizedImage($realPath);

        $uuid = Str::uuid()->toString();
        $relativePath = "dossiers/{$dossier->id}/{$uuid}.{$extension}";

        Storage::disk($disk)->put($relativePath, $payload);

        try {
            $document = DB::transaction(function () use (
                $dossier,
                $type,
                $relativePath,
                $file,
                $extension,
                $payload,
                $replace,
                $actor,
                $commentaire
            ): Document {
                if ($replace !== null) {
                    $this->withoutModelAudit(function () use ($replace): void {
                        $replace->update([
                            'est_archive' => true,
                            'archived_at' => now(),
                        ]);
                    });
                }

                $createDocument = fn (): Document => Document::create([
                    'dossier_id' => $dossier->id,
                    'type' => $type,
                    'chemin_prive' => $relativePath,
                    'nom_original' => Str::limit($file->getClientOriginalName(), 255, ''),
                    'format' => $extension,
                    'taille_octets' => strlen($payload),
                    'version' => $replace ? (((int) $replace->version) + 1) : 1,
                    'sha256' => hash('sha256', $payload),
                    'commentaire' => $commentaire,
                    'est_archive' => false,
                    'remplace_document_id' => $replace?->id,
                ]);

                if ($replace !== null) {
                    $document = $this->withoutModelAudit($createDocument);

                    activity('documents')
                        ->causedBy($actor)
                        ->performedOn($document)
                        ->event('replaced')
                        ->withProperties([
                            'dossier_id' => $dossier->id,
                            'type' => $type->value,
                            'ancien_document_id' => $replace->id,
                            'nouveau_document_id' => $document->id,
                        ])
                        ->log("Remplacement du document {$type->label()} (archive #{$replace->id})");

                    return $document;
                }

                return $createDocument();
            });

            if (! $isPdf) {
                GenerateDocumentThumbnailJob::dispatch($document->id);
            }

            return $document;
        } catch (Throwable $e) {
            Storage::disk($disk)->delete($relativePath);

            throw $e;
        }
    }

    /**
     * Detect real MIME type from file bytes using fileinfo.
     */
    private function detectRealMimeType(string $realPath): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        if ($finfo === false) {
            return '';
        }

        $mime = finfo_file($finfo, $realPath);
        finfo_close($finfo);

        return is_string($mime) ? strtolower($mime) : '';
    }

    /**
     * Ensure detected MIME type is allowed for the requested document type.
     *
     * @throws ValidationException
     */
    private function resolveAllowedExtension(string $mime, DocumentType $type): string
    {
        if (isset(self::IMAGE_MIME_MAP[$mime])) {
            return self::IMAGE_MIME_MAP[$mime];
        }

        if ($mime === 'application/pdf' && $type->allowsPdf()) {
            return 'pdf';
        }

        $allowedText = $type->allowsPdf() ? 'JPG, PNG, WebP ou PDF' : 'JPG, PNG ou WebP';

        throw ValidationException::withMessages([
            'file' => "Format de fichier non autorisé ({$mime}). Formats acceptés : {$allowedText}.",
        ]);
    }

    /**
     * Verify PDF signature bytes and return contents.
     *
     * @throws ValidationException
     */
    private function readValidatedPdf(string $realPath): string
    {
        $content = file_get_contents($realPath);

        if ($content === false || ! str_starts_with($content, '%PDF-')) {
            throw ValidationException::withMessages([
                'file' => 'Le fichier PDF est invalide ou corrompu.',
            ]);
        }

        return $content;
    }

    /**
     * Decode image, resize down to max 2000 px, strip EXIF/ICC metadata, and re-encode as WebP.
     *
     * @throws ValidationException
     */
    private function reencodeSanitizedImage(string $realPath): string
    {
        $maxDimension = (int) config('soroc.documents.max_dimension_px', 2000);

        try {
            $manager = ImageManager::usingDriver(Driver::class);
            $image = $manager->decodePath($realPath);
            $image->orient();
            $image->removeProfile();
            $image->scaleDown(width: $maxDimension, height: $maxDimension);

            return $image->encode(new WebpEncoder(quality: 82, strip: true))->toString();
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'file' => 'L\'image est corrompue ou illisible et n\'a pas pu être traitée.',
            ]);
        }
    }

    /**
     * Temporarily suppress Eloquent model event logging when emitting a single composite event.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function withoutModelAudit(callable $callback): mixed
    {
        $status = app(ActivityLogStatus::class);
        $wasDisabled = $status->disabled();
        $status->disable();

        try {
            return $callback();
        } finally {
            if (! $wasDisabled) {
                $status->enable();
            }
        }
    }
}
