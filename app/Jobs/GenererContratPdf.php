<?php

namespace App\Jobs;

use App\Enums\DocumentType;
use App\Models\Dossier;
use App\Models\User;
use App\Services\PdfDocumentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenererContratPdf implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(
        public readonly int $dossierId,
        public readonly ?int $actorId = null,
    ) {}

    public function handle(PdfDocumentService $pdfService): void
    {
        $dossier = Dossier::withoutRoleScope()
            ->with([
                'client.localisation',
                'garant.localisation',
                'motoThermiq',
                'motoElectrique',
                'contractType',
                'validateur',
                'avis',
            ])
            ->find($this->dossierId);

        if (! $dossier) {
            return;
        }

        $dossier->update(['contrat_pdf_status' => 'pending']);

        try {
            $actor = $this->actorId ? User::query()->find($this->actorId) : null;
            $pdfService->generateAndStoreDossierPdf($dossier, DocumentType::ContratLeasing, $actor);
            $dossier->update(['contrat_pdf_status' => 'ready']);
        } catch (Throwable $exception) {
            $dossier->update(['contrat_pdf_status' => 'failed']);

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        Dossier::withoutRoleScope()
            ->whereKey($this->dossierId)
            ->update(['contrat_pdf_status' => 'failed']);
    }
}
