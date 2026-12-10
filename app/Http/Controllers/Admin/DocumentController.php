<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DocumentType;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateDocumentThumbnailJob;
use App\Models\Document;
use App\Models\Dossier;
use App\Services\DossierOnboardingService;
use App\Services\SecureDocumentStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function __construct(
        private readonly SecureDocumentStorage $storage,
    ) {}

    /**
     * Store or replace a private document attached to a dossier.
     */
    public function store(Request $request, Dossier $dossier): JsonResponse|RedirectResponse
    {
        $maxSizeKb = (int) config('soroc.documents.max_size_kb', 5120);

        $validated = $request->validate([
            'type' => ['required', Rule::enum(DocumentType::class)],
            'file' => ['required', 'file', "max:{$maxSizeKb}"],
            'replace_document_id' => [
                'nullable',
                'integer',
                Rule::exists('documents', 'id')->where('dossier_id', $dossier->id),
            ],
            'commentaire' => ['nullable', 'string', 'max:500'],
        ]);

        $documentType = DocumentType::from($validated['type']);

        Gate::authorize('uploadSigned', [$dossier, $documentType]);

        $replaceDocument = ! empty($validated['replace_document_id'])
            ? Document::where('dossier_id', $dossier->id)->findOrFail($validated['replace_document_id'])
            : null;

        $wasIncomplete = $dossier->statut === \App\Enums\DossierStatut::Incomplet;

        $document = $this->storage->storeForDossier(
            dossier: $dossier,
            type: $documentType,
            file: $request->file('file'),
            actor: $request->user(),
            replace: $replaceDocument,
            commentaire: $validated['commentaire'] ?? null,
        );

        $dossier = app(DossierOnboardingService::class)->syncIncompleteCompletion($dossier->fresh());
        $becameBrouillon = $wasIncomplete && $dossier->statut === \App\Enums\DossierStatut::Brouillon;

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Document enregistré de manière sécurisée.',
                'document' => [
                    'id' => $document->id,
                    'type' => $document->type->value,
                    'type_label' => $document->type->label(),
                    'format' => $document->format,
                    'taille_octets' => $document->taille_octets,
                    'url' => route('admin.documents.show', $document),
                    'signed_url' => URL::temporarySignedRoute('admin.documents.signed', now()->addMinutes(15), ['document' => $document]),
                ],
            ], 201);
        }

        $successMsg = $becameBrouillon
            ? "Le document ({$document->type->label()}) a été enregistré. Le dossier est maintenant complet (Brouillon) et prêt pour l'assignation."
            : "Le document ({$document->type->label()}) a été enregistré.";

        return back()->with('success', $successMsg);
    }

    /**
     * Stream a private document to an authorized user and log the consultation.
     */
    public function show(Request $request, Document $document): StreamedResponse
    {
        Gate::authorize('view', $document);

        return $this->streamPrivateDocument($request, $document, 'direct');
    }

    /**
     * Stream a private document via a temporary signed URL to an authorized user and log the consultation.
     */
    public function signedShow(Request $request, Document $document): StreamedResponse
    {
        Gate::authorize('view', $document);

        return $this->streamPrivateDocument($request, $document, 'signed_url');
    }

    /**
     * Mark a document as compliant or non-compliant with an optional/required comment.
     */
    public function updateCompliance(Request $request, Document $document): RedirectResponse
    {
        Gate::authorize('verifyCompliance', $document);

        $validated = $request->validate([
            'est_conforme' => ['required', 'boolean'],
            'commentaire' => [
                Rule::requiredIf(! $request->boolean('est_conforme')),
                'nullable',
                'string',
                'max:500',
            ],
        ], [
            'commentaire.required' => 'Un commentaire est obligatoire lorsque le document est marqué non conforme.',
        ]);

        $document->update([
            'est_conforme' => (bool) $validated['est_conforme'],
            'commentaire' => $validated['commentaire'] ?? null,
            'verifie_par' => $request->user()->id,
            'verifie_at' => now(),
        ]);

        return redirect()
            ->route('admin.dossiers.show', ['dossier' => $document->dossier_id, 'tab' => 'documents'])
            ->with('success', 'Statut de conformité du document mis à jour.');
    }

    private function streamPrivateDocument(Request $request, Document $document, string $mode): StreamedResponse
    {
        $disk = (string) config('soroc.documents.disk', 'local');

        if (! Storage::disk($disk)->exists($document->chemin_prive)) {
            abort(404);
        }

        if ($request->query('vue') !== 'miniature') {
            $action = $request->query('action');
            $isDownload = $request->boolean('download') || $action === 'download';
            $isPrint = $action === 'print';

            $event = match (true) {
                $isPrint => 'printed',
                $isDownload => 'downloaded',
                default => 'viewed',
            };

            $verb = match ($event) {
                'printed' => 'Impression',
                'downloaded' => 'Téléchargement',
                default => 'Consultation',
            };

            activity('documents')
                ->causedBy($request->user())
                ->performedOn($document)
                ->event($event)
                ->withProperties([
                    'dossier_id' => $document->dossier_id,
                    'type' => $document->type->value,
                    'mode' => $mode,
                    'action' => $event,
                ])
                ->log("{$verb} du document {$document->type->label()} (#{$document->id})");
        }

        $isMiniature = $request->query('vue') === 'miniature' && strtolower((string) $document->format) !== 'pdf';
        $thumbnailPath = GenerateDocumentThumbnailJob::thumbnailPath($document);
        $targetPath = ($isMiniature && Storage::disk($disk)->exists($thumbnailPath))
            ? $thumbnailPath
            : $document->chemin_prive;

        $mime = Storage::disk($disk)->mimeType($targetPath) ?: 'application/octet-stream';
        $filename = $document->nom_original ?? basename($targetPath);
        $size = Storage::disk($disk)->size($targetPath);
        $disposition = ($request->boolean('download') || $request->query('action') === 'download')
            ? 'attachment'
            : 'inline';

        return response()->stream(
            function () use ($disk, $targetPath): void {
                $stream = Storage::disk($disk)->readStream($targetPath);
                if (! is_resource($stream)) {
                    return;
                }

                try {
                    while (! feof($stream)) {
                        echo fread($stream, 8192);
                        flush();
                    }
                } finally {
                    fclose($stream);
                }
            },
            200,
            array_filter([
                'Content-Type' => $mime,
                'Content-Disposition' => $disposition.'; filename="'.addcslashes((string) $filename, '"\\').'"',
                'Content-Length' => is_int($size) && $size > 0 ? (string) $size : null,
                'X-Content-Type-Options' => 'nosniff',
                'X-Accel-Buffering' => 'no',
                'Cache-Control' => 'private, max-age=3600',
            ], fn ($v) => $v !== null)
        );
    }
}
