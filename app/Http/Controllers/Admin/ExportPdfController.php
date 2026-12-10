<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MotoElectriqueStatut;
use App\Http\Controllers\Controller;
use App\Models\MotoElectrique;
use App\Models\MotoThermiq;
use App\Queries\DossierFilterQuery;
use App\Services\PdfDocumentService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExportPdfController extends Controller
{
    public function __construct(
        private readonly PdfDocumentService $pdfService,
    ) {}

    /**
     * Export filtered clients/dossiers list as PDF.
     */
    public function dossiers(Request $request): Response
    {
        $dossiers = DossierFilterQuery::build($request, $request->user())
            ->with(['client', 'motoThermiq', 'motoElectrique', 'contractType'])
            ->latest('id')
            ->limit(500)
            ->get();

        $binary = $this->pdfService->renderFilteredListPdf('pdf.exports.dossiers-list', [
            'dossiers' => $dossiers,
            'filterSummary' => $this->buildFilterSummary($request),
        ]);

        $this->logExport($request, 'dossiers', $dossiers->count());

        return $this->pdfResponse($binary, 'soroc-liste-clients-dossiers.pdf');
    }

    /**
     * Export filtered thermique motorcycles list as PDF.
     */
    public function motosThermiq(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();
        $etat = $request->string('etat_acquisition')->trim()->toString();
        $statutDossier = $request->string('statut')->trim()->toString();

        $motos = MotoThermiq::query()
            ->with(['client', 'dossier'])
            ->whereHas('dossier', fn ($q) => $q->whereIn('id', DossierFilterQuery::build($request, $request->user())->select('id')))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('immatriculation', 'like', "%{$search}%")
                        ->orWhere('numero_chassis', 'like', "%{$search}%")
                        ->orWhere('modele', 'like', "%{$search}%");
                });
            })
            ->when($etat !== '', fn ($query) => $query->where('etat_acquisition', $etat))
            ->when($statutDossier !== '', fn ($query) => $query->whereHas('dossier', fn ($d) => $d->where('statut', $statutDossier)))
            ->latest('id')
            ->limit(500)
            ->get();

        $binary = $this->pdfService->renderFilteredListPdf('pdf.exports.motos-thermiq-list', [
            'motos' => $motos,
            'filterSummary' => $this->buildFilterSummary($request),
        ]);

        $this->logExport($request, 'motos_thermiq', $motos->count());

        return $this->pdfResponse($binary, 'soroc-liste-motos-thermique.pdf');
    }

    /**
     * Export filtered electric motorcycles inventory list as PDF.
     */
    public function motosElectriques(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();
        $statut = $request->string('statut')->trim()->toString();

        $motos = MotoElectrique::query()
            ->with(['dossier.client'])
            ->search($search)
            ->when(
                MotoElectriqueStatut::tryFrom($statut) !== null,
                fn ($query) => $query->where('statut', $statut)
            )
            ->latest('id')
            ->limit(500)
            ->get();

        $binary = $this->pdfService->renderFilteredListPdf('pdf.exports.motos-electriques-list', [
            'motos' => $motos,
            'filterSummary' => $this->buildFilterSummary($request),
        ]);

        $this->logExport($request, 'motos_electriques', $motos->count());

        return $this->pdfResponse($binary, 'soroc-parc-motos-electriques.pdf');
    }

    private function buildFilterSummary(Request $request): string
    {
        $parts = [];
        foreach (['search' => 'Recherche', 'statut' => 'Statut', 'date_debut' => 'Du', 'date_fin' => 'Au', 'etat_acquisition' => 'Acquisition'] as $param => $label) {
            $val = $request->string($param)->trim()->toString();
            if ($val !== '') {
                $parts[] = "{$label} : {$val}";
            }
        }

        return implode(' | ', $parts);
    }

    private function pdfResponse(string $binary, string $filename): Response
    {
        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=60',
        ]);
    }

    private function logExport(Request $request, string $kind, int $count): void
    {
        activity('exports')
            ->causedBy($request->user())
            ->event('pdf_exported')
            ->withProperties([
                'export' => $kind,
                'count' => $count,
                'filters' => $request->query(),
            ])
            ->log("Export PDF ({$kind}) : {$count} ligne(s)");
    }
}
