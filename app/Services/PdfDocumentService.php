<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Enums\DossierEtapeAvis;
use App\Models\Document;
use App\Models\Dossier;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\ActivityLogStatus;
use Throwable;

class PdfDocumentService
{
    /**
     * Generate a contractual PDF for a dossier and persist it privately in Documents storage.
     */
    public function generateAndStoreDossierPdf(Dossier $dossier, DocumentType $type, ?User $actor = null): Document
    {
        $dossier->loadMissing([
            'client.localisation',
            'garant.localisation',
            'motoThermiq',
            'motoElectrique',
            'contractType',
            'validateur',
            'retraitAgent',
            'livraisonAgent',
            'visiteAgent',
            'avis.user',
        ]);

        if ($type === DocumentType::ContratLeasing) {
            $updates = [];
            if (blank($dossier->numero_contrat)) {
                $updates['numero_contrat'] = Dossier::generateNumero('CTR', 5);
            }
            if (blank($dossier->contrat_verification_token)) {
                $updates['contrat_verification_token'] = Str::random(40);
            }
            if ($updates !== []) {
                $dossier->update($updates);
            }
        }

        $configuredContratView = (string) config('soroc.pdf.contrat_template', 'pdf.contrat-leasing');
        $viewName = match ($type) {
            DocumentType::DocumentVisiteSigne => 'pdf.pv-visite',
            DocumentType::ContratLeasing => view()->exists($configuredContratView) ? $configuredContratView : 'pdf.contrat-leasing',
            DocumentType::BordereauRetrait => 'pdf.bordereau-retrait',
            DocumentType::AttestationMiseDisposition => 'pdf.attestation-mise-disposition',
            DocumentType::BordereauLivraison => 'pdf.bordereau-livraison',
            default => throw new \InvalidArgumentException("Type PDF non géré : {$type->value}"),
        };

        $existing = $dossier->activeDocuments()
            ->where('type', $type->value)
            ->latest('id')
            ->first();
        $nextVersion = $existing ? (((int) $existing->version) + 1) : 1;

        $visiteAvis = $dossier->avis
            ->where('etape', DossierEtapeAvis::Visite)
            ->sortByDesc('id')
            ->first();

        $stepEtape = match ($type) {
            DocumentType::DocumentVisiteSigne => DossierEtapeAvis::Visite,
            DocumentType::BordereauRetrait => DossierEtapeAvis::Retrait,
            DocumentType::AttestationMiseDisposition, DocumentType::BordereauLivraison => DossierEtapeAvis::Livraison,
            default => null,
        };
        $stepAvis = $stepEtape
            ? $dossier->avis->where('etape', $stepEtape)->sortByDesc('id')->first()
            : null;

        $extractSignature = static function (?array $checklist, string $key): ?string {
            $val = $checklist[$key] ?? null;

            return (is_string($val) && str_starts_with($val, 'data:image/png;base64,')) ? $val : null;
        };
        $stepChecklist = is_array($stepAvis?->checklist) ? $stepAvis->checklist : null;
        $signatureAgentDataUri = $extractSignature($stepChecklist, 'signature_agent');
        $signatureClientDataUri = $extractSignature($stepChecklist, 'signature_client');
        $signatureGarantDataUri = $extractSignature($stepChecklist, 'signature_garant');

        $verificationToken = Str::random(48);
        $verificationUrl = route('documents.verify', ['token' => $verificationToken]);
        $qrCodeDataUri = $this->buildQrCodeDataUri($verificationUrl);
        $staticMapDataUri = $type === DocumentType::ContratLeasing
            ? app(StaticMapService::class)->buildForDossier($dossier, $visiteAvis)
            : null;

        $pdfBinary = Pdf::loadView($viewName, [
            'dossier' => $dossier,
            'generatedAt' => now(),
            'contractNumber' => $dossier->numero_contrat ?: $dossier->numero,
            'documentVersion' => $nextVersion,
            'verificationUrl' => $verificationUrl,
            'qrCodeDataUri' => $qrCodeDataUri,
            'staticMapDataUri' => $staticMapDataUri,
            'visiteAvis' => $visiteAvis,
            'signatureAgentDataUri' => $signatureAgentDataUri,
            'signatureClientDataUri' => $signatureClientDataUri,
            'signatureGarantDataUri' => $signatureGarantDataUri,
        ])->setPaper('a4', 'portrait')->output();

        $disk = (string) config('soroc.documents.disk', 'local');
        $uuid = Str::uuid()->toString();
        $relativePath = "dossiers/{$dossier->id}/{$uuid}.pdf";
        if (! Storage::disk($disk)->put($relativePath, $pdfBinary)) {
            throw new \RuntimeException("Impossible d'enregistrer le PDF généré pour le dossier {$dossier->numero}.");
        }

        try {
            return DB::transaction(function () use ($dossier, $type, $relativePath, $pdfBinary, $existing, $actor, $verificationToken): Document {
                $status = app(ActivityLogStatus::class);
                $wasDisabled = $status->disabled();
                $status->disable();

                try {
                    if ($existing) {
                        $existing->update([
                            'est_archive' => true,
                            'archived_at' => now(),
                        ]);
                    }

                    $document = Document::create([
                        'dossier_id' => $dossier->id,
                        'type' => $type,
                        'chemin_prive' => $relativePath,
                        'nom_original' => Str::slug($type->value.'-'.$dossier->numero).'.pdf',
                        'format' => 'pdf',
                        'taille_octets' => strlen($pdfBinary),
                        'version' => $existing ? (((int) $existing->version) + 1) : 1,
                        'sha256' => hash('sha256', $pdfBinary),
                        'verification_token' => $verificationToken,
                        'remplace_document_id' => $existing?->id,
                        'est_conforme' => true,
                        'verifie_par' => $actor?->id,
                        'verifie_at' => now(),
                        'commentaire' => 'Document PDF généré automatiquement par le système SOROC-P',
                    ]);
                } finally {
                    if (! $wasDisabled) {
                        $status->enable();
                    }
                }

                activity('documents')
                    ->causedBy($actor)
                    ->performedOn($document)
                    ->event('pdf_generated')
                    ->withProperties([
                        'dossier_id' => $dossier->id,
                        'dossier_numero' => $dossier->numero,
                        'numero_contrat' => $dossier->numero_contrat,
                        'type' => $type->value,
                        'version' => $document->version,
                        'sha256' => $document->sha256,
                        'taille_octets' => $document->taille_octets,
                    ])
                    ->log("Génération automatique du PDF {$type->label()} (v{$document->version}) pour le dossier {$dossier->numero}");

                return $document;
            });
        } catch (Throwable $exception) {
            Storage::disk($disk)->delete($relativePath);

            throw $exception;
        }
    }

    private function buildQrCodeDataUri(string $url): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'scale' => 4,
        ]);

        return (new QRCode($options))->render($url);
    }

    /**
     * Render any filtered report list directly as a downloadable/streamable PDF binary.
     *
     * @param  array<string, mixed>  $data
     */
    public function renderFilteredListPdf(string $view, array $data, string $orientation = 'landscape'): string
    {
        return Pdf::loadView($view, array_merge($data, [
            'generatedAt' => now(),
        ]))->setPaper('a4', $orientation)->output();
    }
}
