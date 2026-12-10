<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DocumentType;
use App\Enums\DossierStatut;
use App\Enums\MotoElectriqueStatut;
use App\Http\Controllers\Controller;
use App\Models\Dossier;
use App\Models\MotoElectrique;
use App\Services\DossierWorkflow;
use App\Services\DossierWorkflowService;
use App\Services\PdfDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LivraisonController extends Controller
{
    public function __construct(
        private readonly DossierWorkflowService $workflow,
    ) {}

    /**
     * List dossiers ready for electric motorcycle delivery (RETRAIT_FAIT and LIVRE).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->can('dossiers.livraison.effectuer'), 403);

        $search = $request->string('search')->trim()->toString();

        $dossiers = Dossier::query()
            ->whereIn('statut', [DossierStatut::RetraitFait->value, DossierStatut::Livre->value])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('numero', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($c) => $c
                            ->where('nom', 'like', "%{$search}%")
                            ->orWhere('prenom', 'like', "%{$search}%")
                            ->orWhere('telephone', 'like', "%{$search}%"));
                });
            })
            ->with(['client', 'motoThermiq', 'motoElectrique', 'contractType', 'activeDocuments'])
            ->orderByRaw("CASE WHEN statut = 'retrait_fait' THEN 0 ELSE 1 END")
            ->latest('retrait_at')
            ->orderByDesc('id')
            ->cursorPaginate(15)
            ->withQueryString();

        $stockFreeCount = MotoElectrique::query()->disponibles()->count();

        return view('admin.livraison.index', [
            'dossiers' => $dossiers,
            'search' => $search,
            'stockFreeCount' => $stockFreeCount,
        ]);
    }

    /**
     * Delivery screen: document checklist, electric bike search & pagination, transactional lock, digital signature.
     */
    public function show(Request $request, Dossier $dossier): View
    {
        Gate::authorize('view', $dossier);
        abort_unless($request->user() && $request->user()->can('dossiers.livraison.effectuer'), 403);

        $dossier->load([
            'client',
            'garant',
            'motoThermiq',
            'motoElectrique',
            'contractType',
            'retraitAgent',
            'livraisonAgent',
            'activeDocuments',
            'avis.user',
        ]);

        $stockQuery = $request->string('stock_q')->trim()->toString();
        $modeleFilter = $request->string('modele')->trim()->toString();
        $plaqueFilter = $request->string('immatriculation')->trim()->toString();
        $chassisFilter = $request->string('numero_chassis')->trim()->toString();

        $availableMotos = MotoElectrique::query()
            ->where(function ($q) use ($dossier): void {
                $q->where('statut', MotoElectriqueStatut::Disponible->value)
                    ->orWhere(fn ($r) => $r->where('statut', MotoElectriqueStatut::Reservee->value)->where('dossier_id', $dossier->id));
            })
            ->search($stockQuery)
            ->when($modeleFilter !== '', fn ($q) => $q->where('modele', 'like', "%{$modeleFilter}%"))
            ->when($plaqueFilter !== '', fn ($q) => $q->where('immatriculation', 'like', "%{$plaqueFilter}%"))
            ->when($chassisFilter !== '', fn ($q) => $q->where('numero_chassis', 'like', "%{$chassisFilter}%"))
            ->orderBy('modele')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $attestationDoc = $dossier->activeDocuments->firstWhere('type', DocumentType::AttestationMiseDisposition);
        $bordereauLivraisonDoc = $dossier->activeDocuments->firstWhere('type', DocumentType::BordereauLivraison);

        if (in_array($dossier->statut, [DossierStatut::Livre, DossierStatut::Cloture], true)) {
            $pdfService = app(PdfDocumentService::class);
            if (! $attestationDoc) {
                $attestationDoc = $pdfService->generateAndStoreDossierPdf($dossier, DocumentType::AttestationMiseDisposition, $request->user());
            }
            if (! $bordereauLivraisonDoc) {
                $bordereauLivraisonDoc = $pdfService->generateAndStoreDossierPdf($dossier, DocumentType::BordereauLivraison, $request->user());
            }
        }

        return view('admin.livraison.show', [
            'dossier' => $dossier,
            'availableMotos' => $availableMotos,
            'stockQuery' => $stockQuery,
            'modeleFilter' => $modeleFilter,
            'plaqueFilter' => $plaqueFilter,
            'chassisFilter' => $chassisFilter,
            'attestationDoc' => $attestationDoc,
            'bordereauLivraisonDoc' => $bordereauLivraisonDoc,
        ]);
    }

    /**
     * Reserve an available electric motorcycle atomically (status -> RESERVEE) before final delivery.
     */
    public function reserverMoto(Request $request, Dossier $dossier): RedirectResponse
    {
        Gate::authorize('deliver', $dossier);

        $validated = $request->validate([
            'moto_electrique_id' => ['required', 'integer', Rule::exists(MotoElectrique::class, 'id')],
        ]);

        $moto = $this->workflow->reserveMotoElectriqueForDossier(
            $dossier,
            $request->user(),
            (int) $validated['moto_electrique_id'],
        );

        return redirect()
            ->route('admin.livraison.show', $dossier)
            ->with('success', "Moto électrique {$moto->numero_chassis} réservée pour {$dossier->numero} (statut RÉSERVÉE).");
    }

    /**
     * Assign electric motorcycle (RESERVEE -> LIVREE), verify documents, upload electric taxi right photo, generate 2 PDFs -> LIVRE.
     */
    public function livrer(Request $request, Dossier $dossier): RedirectResponse
    {
        Gate::authorize('deliver', $dossier);

        $maxKb = (int) config('soroc.documents.max_size_kb', 5120);
        $validated = $request->validate([
            'moto_electrique_id' => ['required', 'integer', Rule::exists(MotoElectrique::class, 'id')],
            'droit_taxi_electrique' => ['required', 'file', "max:{$maxKb}"],
            'verified_documents' => ['required', 'array', 'min:1'],
            'verified_documents.*' => ['integer'],
            'avis' => ['nullable', 'string', 'max:2000'],
            'signature_client' => ['nullable', 'string', 'max:300000'],
            'signature_agent' => ['nullable', 'string', 'max:300000'],
        ], [
            'moto_electrique_id.required' => 'Veuillez sélectionner une moto électrique libre dans le stock.',
            'droit_taxi_electrique.required' => 'La photo du droit taxi de la moto électrique est obligatoire.',
            'verified_documents.required' => 'Veuillez cocher la vérification des documents du dossier avant livraison.',
        ]);

        DossierWorkflow::transition($dossier, 'livrer', $request->user(), [
            'moto_electrique_id' => (int) $validated['moto_electrique_id'],
            'droit_taxi_electrique' => $request->file('droit_taxi_electrique'),
            'verified_documents' => $validated['verified_documents'],
            'avis' => $validated['avis'] ?? null,
            'signature_client' => $validated['signature_client'] ?? null,
            'signature_agent' => $validated['signature_agent'] ?? null,
        ]);

        return redirect()
            ->route('admin.livraison.show', $dossier)
            ->with('success', "Livraison validée pour {$dossier->numero}. L'Attestation de mise à disposition et le Bordereau de livraison PDF ont été générés.");
    }
}
