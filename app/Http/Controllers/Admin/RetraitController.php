<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DocumentType;
use App\Enums\DossierEtapeAvis;
use App\Enums\DossierStatut;
use App\Http\Controllers\Controller;
use App\Models\Dossier;
use App\Services\DossierWorkflow;
use App\Services\DossierWorkflowService;
use App\Services\PdfDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RetraitController extends Controller
{
    public function __construct(
        private readonly DossierWorkflowService $workflow,
    ) {}

    /**
     * List all VALIDE dossiers whose thermique motorcycle has not yet been retrieved.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->can('dossiers.retrait.effectuer'), 403);

        $search = $request->string('search')->trim()->toString();
        $statutFilter = in_array($request->string('statut')->toString(), ['valide', 'retrait_fait', 'tous'], true)
            ? $request->string('statut')->toString()
            : 'valide';

        $dossiers = Dossier::query()
            ->when($statutFilter === 'valide', fn ($q) => $q->where('statut', DossierStatut::Valide->value)->whereNull('retrait_at'))
            ->when($statutFilter === 'retrait_fait', fn ($q) => $q->where('statut', DossierStatut::RetraitFait->value))
            ->when($statutFilter === 'tous', fn ($q) => $q->whereIn('statut', [DossierStatut::Valide->value, DossierStatut::RetraitFait->value]))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('numero', 'like', "%{$search}%")
                        ->orWhere('numero_contrat', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($c) => $c
                            ->where('nom', 'like', "%{$search}%")
                            ->orWhere('prenom', 'like', "%{$search}%")
                            ->orWhere('telephone', 'like', "%{$search}%"))
                        ->orWhereHas('motoThermiq', fn ($m) => $m
                            ->where('immatriculation', 'like', "%{$search}%")
                            ->orWhere('numero_chassis', 'like', "%{$search}%"));
                });
            })
            ->with(['client', 'motoThermiq', 'contractType', 'activeDocuments'])
            ->latest('valide_at')
            ->orderByDesc('id')
            ->cursorPaginate(15)
            ->withQueryString();

        return view('admin.retrait.index', [
            'dossiers' => $dossiers,
            'search' => $search,
            'statutFilter' => $statutFilter,
        ]);
    }

    /**
     * Physical thermique inspection screen comparing recorded photos/plate/chassis against actual bike.
     */
    public function show(Request $request, Dossier $dossier): View
    {
        Gate::authorize('view', $dossier);
        abort_unless($request->user() && $request->user()->can('dossiers.retrait.effectuer'), 403);

        $dossier->load([
            'client',
            'garant',
            'motoThermiq',
            'contractType',
            'validateur',
            'activeDocuments',
            'avis.user',
        ]);

        $motoDocs = $dossier->activeDocuments->filter(
            fn ($doc): bool => in_array($doc->type, [
                DocumentType::CarteGrise,
                DocumentType::PhotoMotoThermiq,
                DocumentType::PhotoRetrait,
            ], true)
        );

        $bordereauDoc = $dossier->activeDocuments->firstWhere('type', DocumentType::BordereauRetrait);
        if (! $bordereauDoc && in_array($dossier->statut, [DossierStatut::RetraitFait, DossierStatut::Livre, DossierStatut::Cloture], true)) {
            $bordereauDoc = app(PdfDocumentService::class)->generateAndStoreDossierPdf(
                $dossier,
                DocumentType::BordereauRetrait,
                $request->user()
            );
        }
        $droitTaxiDoc = $dossier->activeDocuments->firstWhere('type', DocumentType::DroitTaxi);
        $retraitAvis = $dossier->avis->where('etape', DossierEtapeAvis::Retrait)->sortByDesc('id')->values();

        return view('admin.retrait.show', [
            'dossier' => $dossier,
            'motoDocs' => $motoDocs,
            'bordereauDoc' => $bordereauDoc,
            'droitTaxiDoc' => $droitTaxiDoc,
            'retraitAvis' => $retraitAvis,
        ]);
    }

    /**
     * Validate physical conformity -> RETRAIT_FAIT + automatic Bordereau de Retrait PDF.
     */
    public function valider(Request $request, Dossier $dossier): RedirectResponse
    {
        Gate::authorize('retire', $dossier);

        $maxKb = (int) config('soroc.documents.max_size_kb', 5120);
        $validated = $request->validate([
            'checklist' => ['required', 'array', 'min:1'],
            'avis' => ['nullable', 'string', 'max:2000'],
            'signature_client' => ['nullable', 'string', 'max:300000'],
            'signature_agent' => ['nullable', 'string', 'max:300000'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['file', "max:{$maxKb}"],
        ], [
            'checklist.required' => 'Veuillez cocher la checklist de conformité physique de la moto thermique.',
        ]);

        DossierWorkflow::transition($dossier, 'retirer', $request->user(), [
            'avis' => $validated['avis'] ?? null,
            'checklist' => $validated['checklist'],
            'signature_client' => $validated['signature_client'] ?? null,
            'signature_agent' => $validated['signature_agent'] ?? null,
            'photos' => $request->file('photos', []),
        ]);

        return redirect()
            ->route('admin.retrait.show', $dossier)
            ->with('success', "Retrait thermique validé pour {$dossier->numero}. Le bordereau de retrait PDF a été généré.");
    }

    /**
     * Report non-conformity with reason and notify Validation.
     */
    public function nonConforme(Request $request, Dossier $dossier): RedirectResponse
    {
        Gate::authorize('retire', $dossier);

        $maxKb = (int) config('soroc.documents.max_size_kb', 5120);
        $validated = $request->validate([
            'motif' => ['required', 'string', 'min:5', 'max:1500'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['file', "max:{$maxKb}"],
        ], [
            'motif.required' => 'Le motif de non-conformité est obligatoire.',
            'motif.min' => 'Décrivez la non-conformité avec au moins 5 caractères.',
        ]);

        $this->workflow->reportRetraitNonConforme(
            $dossier,
            $request->user(),
            $validated['motif'],
            $request->file('photos', []),
        );

        return redirect()
            ->route('admin.retrait.show', $dossier)
            ->with('warning', 'Non-conformité enregistrée et notifiée au rôle Validation.');
    }
}
