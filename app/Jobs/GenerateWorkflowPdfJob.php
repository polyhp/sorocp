<?php

namespace App\Jobs;

use App\Enums\DocumentType;
use App\Models\Dossier;
use App\Models\User;
use App\Services\PdfDocumentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateWorkflowPdfJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $dossierId,
        public readonly string $documentTypeValue,
        public readonly ?int $actorId = null,
    ) {}

    public function handle(PdfDocumentService $pdfService): void
    {
        $dossier = Dossier::withoutRoleScope()
            ->with(['client.localisation', 'garant.localisation', 'motoThermiq', 'motoElectrique', 'contractType', 'validateur', 'visiteAgent', 'retraitAgent', 'livraisonAgent', 'avis.user'])
            ->find($this->dossierId);

        if (! $dossier) {
            return;
        }

        $type = DocumentType::tryFrom($this->documentTypeValue);
        if (! $type || ! $type->isGeneratedContractualPdf()) {
            return;
        }

        $actor = $this->actorId ? User::find($this->actorId) : null;
        $pdfService->generateAndStoreDossierPdf($dossier, $type, $actor);
    }
}
