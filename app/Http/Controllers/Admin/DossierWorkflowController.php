<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DocumentType;
use App\Enums\DossierEtapeAvis;
use App\Http\Controllers\Controller;
use App\Models\Dossier;
use App\Models\MotoElectrique;
use App\Services\DossierWorkflowService;
use App\Support\PlusCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DossierWorkflowController extends Controller
{
    public function __construct(
        private readonly DossierWorkflowService $workflow,
    ) {}

    public function submitVisite(Request $request, Dossier $dossier): RedirectResponse
    {
        Gate::authorize('submitVisite', $dossier);

        $validated = $request->validate([
            'avis' => ['required', 'string', 'min:5', 'max:2000'],
            'note' => ['nullable', 'integer', 'min:1', 'max:5'],
            'checklist' => ['nullable', 'array'],
            'gps_visite_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'gps_visite_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'code_unique_map' => ['nullable', 'string', 'max:20'],
            'gps_visite_precision_metres' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'gps_visite_captured_at' => ['nullable', 'date'],
            'gps_garant_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'gps_garant_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'code_unique_map_garant' => ['nullable', 'string', 'max:20'],
            'gps_garant_precision_metres' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'commentaire_ecart' => ['nullable', 'string', 'max:1000'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['file', 'max:5120'],
            'signature_agent' => ['required', 'string', 'max:300000'],
            'signature_client' => ['required', 'string', 'max:300000'],
            'signature_garant' => ['required', 'string', 'max:300000'],
            'version' => ['nullable', 'integer', 'min:1'],
        ], [
            'avis.required' => 'Veuillez saisir votre avis de visite à domicile avant de soumettre.',
            'avis.min' => 'L\'avis de visite doit contenir au moins 5 caractères.',
            'signature_agent.required' => 'La signature de l\'agent de visite est obligatoire.',
            'signature_client.required' => 'La signature du client est obligatoire.',
            'signature_garant.required' => 'La signature du garant est obligatoire.',
        ]);

        $gpsLat = $validated['gps_visite_lat'] ?? null;
        $gpsLng = $validated['gps_visite_lng'] ?? null;

        if (($gpsLat === null || $gpsLng === null) && ! empty($validated['code_unique_map'])) {
            $decoded = PlusCode::decode($validated['code_unique_map']);
            if ($decoded !== null) {
                $gpsLat = $decoded['latitude'];
                $gpsLng = $decoded['longitude'];
            }
        }

        $gpsGarantLat = $validated['gps_garant_lat'] ?? null;
        $gpsGarantLng = $validated['gps_garant_lng'] ?? null;
        if (($gpsGarantLat === null || $gpsGarantLng === null) && ! empty($validated['code_unique_map_garant'])) {
            $decodedGarant = PlusCode::decode($validated['code_unique_map_garant']);
            if ($decodedGarant !== null) {
                $gpsGarantLat = $decodedGarant['latitude'];
                $gpsGarantLng = $decodedGarant['longitude'];
            }
        }

        $this->workflow->submitByVisite($dossier, $request->user(), $validated['avis'], [
            'note' => $validated['note'] ?? null,
            'checklist' => $validated['checklist'] ?? null,
            'gps_visite_lat' => $gpsLat,
            'gps_visite_lng' => $gpsLng,
            'code_unique_map' => $validated['code_unique_map'] ?? null,
            'gps_visite_precision_metres' => $validated['gps_visite_precision_metres'] ?? null,
            'gps_visite_captured_at' => $validated['gps_visite_captured_at'] ?? null,
            'gps_garant_lat' => $gpsGarantLat,
            'gps_garant_lng' => $gpsGarantLng,
            'code_unique_map_garant' => $validated['code_unique_map_garant'] ?? null,
            'gps_garant_precision_metres' => $validated['gps_garant_precision_metres'] ?? null,
            'commentaire_ecart' => $validated['commentaire_ecart'] ?? null,
            'photos' => $request->file('photos', []),
            'signature_agent' => $validated['signature_agent'],
            'signature_client' => $validated['signature_client'],
            'signature_garant' => $validated['signature_garant'],
            'expected_version' => isset($validated['version']) ? (int) $validated['version'] : null,
        ]);

        $dossier->refresh();
        $pvGenerated = $dossier->activeDocuments()
            ->where('type', DocumentType::DocumentVisiteSigne)
            ->exists();

        if (! $request->user()->hasRole('admin')) {
            return redirect()
                ->route('admin.visites.show', $dossier)
                ->with('success', $pvGenerated
                    ? "Le dossier {$dossier->numero} a été soumis à la Validation et le PV de visite PDF a été généré."
                    : "Le dossier {$dossier->numero} a été soumis à la Validation. La génération du PV est en cours ou sera réessayée.");
        }

        return redirect()
            ->route('admin.dossiers.show', $dossier)
            ->with('success', "Le dossier {$dossier->numero} a été soumis avec l'avis de visite.");
    }

    public function valider(Request $request, Dossier $dossier): RedirectResponse
    {
        $validated = $request->validate([
            'avis' => ['nullable', 'string', 'max:2000'],
            'version' => ['nullable', 'integer', 'min:1'],
        ]);

        $this->workflow->validateByValidation(
            $dossier,
            $request->user(),
            $validated['avis'] ?? null,
            isset($validated['version']) ? (int) $validated['version'] : null
        );

        if ($request->input('redirect_to') === 'validation') {
            return redirect()
                ->route('admin.validation.show', $dossier)
                ->with('success', "Le dossier {$dossier->numero} est validé et transmis à l’étape Retrait.");
        }

        if (! $request->user()->hasRole('admin')) {
            return redirect()
                ->route('admin.dossiers.index')
                ->with('success', "Le dossier {$dossier->numero} est validé et transmis à l’étape Retrait.");
        }

        return redirect()
            ->route('admin.dossiers.show', $dossier)
            ->with('success', "Le dossier {$dossier->numero} est validé et transmis à l’étape Retrait.");
    }

    public function refuser(Request $request, Dossier $dossier): RedirectResponse
    {
        $validated = $request->validate([
            'motif_refus' => ['required', 'string', 'min:5', 'max:1000'],
            'avis' => ['nullable', 'string', 'max:2000'],
        ], [
            'motif_refus.required' => 'Veuillez indiquer le motif du refus.',
            'motif_refus.min' => 'Le motif du refus doit contenir au moins 5 caractères.',
        ]);

        $this->workflow->refuseByValidation($dossier, $request->user(), $validated['motif_refus'], $validated['avis'] ?? null);

        if (! $request->user()->hasRole('admin')) {
            return redirect()
                ->route('admin.dossiers.index')
                ->with('success', "Le dossier {$dossier->numero} a été refusé avec notification à l'Accueil.");
        }

        return redirect()
            ->route('admin.dossiers.show', $dossier)
            ->with('success', "Le dossier {$dossier->numero} a été refusé.");
    }

    public function reouvrir(Request $request, Dossier $dossier): RedirectResponse
    {
        $validated = $request->validate([
            'avis' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->workflow->reopenToBrouillon($dossier, $request->user(), $validated['avis'] ?? null);

        return redirect()
            ->route('admin.dossiers.show', $dossier)
            ->with('success', "Le dossier {$dossier->numero} a été réouvert en brouillon pour correction.");
    }

    public function retirer(Request $request, Dossier $dossier): RedirectResponse
    {
        $validated = $request->validate([
            'avis' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->workflow->recordRetraitThermiq($dossier, $request->user(), $validated['avis'] ?? null);

        return redirect()
            ->route('admin.dossiers.show', ['dossier' => $dossier, 'tab' => 'documents'])
            ->with('success', "Retrait thermique validé pour {$dossier->numero}. Le bordereau de retrait PDF a été généré.");
    }

    public function livrer(Request $request, Dossier $dossier): RedirectResponse
    {
        $maxKb = (int) config('soroc.documents.max_size_kb', 5120);

        $validated = $request->validate([
            'moto_electrique_id' => ['required', 'integer', Rule::exists(MotoElectrique::class, 'id')],
            'droit_taxi_electrique' => ['required', 'file', "max:{$maxKb}"],
            'avis' => ['nullable', 'string', 'max:2000'],
        ], [
            'moto_electrique_id.required' => 'Veuillez sélectionner une moto électrique disponible dans le stock.',
            'droit_taxi_electrique.required' => 'La photo du droit taxi de la moto électrique est obligatoire.',
        ]);

        $this->workflow->recordLivraisonElectrique(
            dossier: $dossier,
            actor: $request->user(),
            motoElectriqueId: (int) $validated['moto_electrique_id'],
            droitTaxiElectrique: $request->file('droit_taxi_electrique'),
            avisContenu: $validated['avis'] ?? null
        );

        return redirect()
            ->route('admin.dossiers.show', ['dossier' => $dossier, 'tab' => 'documents'])
            ->with('success', "Moto électrique livrée sur {$dossier->numero}. L'attestation de mise à disposition et le bordereau de livraison PDF ont été générés.");
    }

    public function cloturer(Request $request, Dossier $dossier): RedirectResponse
    {
        $validated = $request->validate([
            'avis' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->workflow->cloturer($dossier, $request->user(), $validated['avis'] ?? null);

        return redirect()
            ->route('admin.dossiers.show', $dossier)
            ->with('success', "Le dossier {$dossier->numero} est désormais clôturé.");
    }

    public function storeAvis(Request $request, Dossier $dossier): RedirectResponse
    {
        $validated = $request->validate([
            'etape' => ['required', Rule::enum(DossierEtapeAvis::class)],
            'contenu' => ['required', 'string', 'min:3', 'max:2000'],
        ], [
            'contenu.required' => 'Veuillez saisir le contenu de votre avis.',
            'contenu.min' => 'L\'avis doit contenir au moins 3 caractères.',
        ]);

        $this->workflow->addAvis(
            dossier: $dossier,
            actor: $request->user(),
            etape: DossierEtapeAvis::from($validated['etape']),
            contenu: $validated['contenu']
        );

        return redirect()
            ->route('admin.dossiers.show', ['dossier' => $dossier, 'tab' => 'informations'])
            ->with('success', 'Votre avis a été enregistré sur le dossier.');
    }
}
