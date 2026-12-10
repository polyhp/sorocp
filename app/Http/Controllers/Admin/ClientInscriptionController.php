<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DossierStatut;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Inscription\Step1EligibilityRequest;
use App\Http\Requests\Admin\Inscription\Step2ClientRequest;
use App\Http\Requests\Admin\Inscription\Step3GarantRequest;
use App\Http\Requests\Admin\Inscription\Step4MotoRequest;
use App\Http\Requests\Admin\Inscription\Step5ContractRequest;
use App\Models\ContractType;
use App\Models\Dossier;
use App\Models\User;
use App\Services\DossierOnboardingService;
use App\Services\PaymentCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClientInscriptionController extends Controller
{
    public function __construct(
        private readonly DossierOnboardingService $onboarding,
        private readonly PaymentCalendar $calendar,
    ) {}

    /**
     * Display the Livewire Accueil multi-step wizard with auto-saved draft resume.
     */
    public function assistant(?Dossier $dossier = null): View
    {
        if ($dossier) {
            Gate::authorize('update', $dossier);
        }

        return view('admin.clients.assistant', [
            'dossier' => $dossier,
        ]);
    }

    /**
     * Display the 6-step client registration wizard for secretaries (with draft resume).
     */
    public function show(Request $request, ?Dossier $dossier = null): View
    {
        if ($dossier) {
            $dossier->load(['client.localisation', 'garant.localisation', 'motoThermiq', 'contractType', 'activeDocuments']);
        }

        $maxStep = $this->resolveMaxReachableStep($dossier);
        $requestedStep = $request->integer('step', $maxStep);
        $currentStep = max(1, min($requestedStep, $maxStep));

        $signatureDate = $dossier?->date_signature?->toDateString() ?? now()->toDateString();
        $startDate = $dossier?->date_debut?->toDateString()
            ?? $this->calendar->defaultStartDate($signatureDate)->toDateString();

        return view('admin.clients.inscription', [
            'dossier' => $dossier,
            'currentStep' => $currentStep,
            'maxReachableStep' => $maxStep,
            'contractTypes' => ContractType::query()->where('est_actif', true)->orderBy('duree_mois')->get(),
            'missingDocuments' => $dossier ? $this->onboarding->missingDocuments($dossier) : [],
            'visiteurs' => User::permission('dossiers.visite.soumettre')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'defaultSignatureDate' => $signatureDate,
            'defaultStartDate' => $startDate,
            'firstPayingDay' => $this->calendar->firstPayingDayFrom($startDate)->toDateString(),
            'minimumAge' => (int) config('soroc.minimum_age', 18),
            'steps' => [
                1 => 'Éligibilité',
                2 => 'Client',
                3 => 'Garant',
                4 => 'Moto thermique',
                5 => 'Contrat',
                6 => 'Récapitulatif',
            ],
        ]);
    }

    public function saveStep1(Step1EligibilityRequest $request, ?Dossier $dossier = null): RedirectResponse
    {
        $dossier = $this->onboarding->saveStep1($dossier, $request->validated(), $request->user());

        return redirect()
            ->route('admin.clients.inscription', ['dossier' => $dossier, 'step' => 2])
            ->with('success', "Brouillon {$dossier->numero} enregistré (Étape 1/6).");
    }

    public function saveStep2(Step2ClientRequest $request, Dossier $dossier): RedirectResponse
    {
        $this->onboarding->saveStep2(
            $dossier,
            $request->validated(),
            [
                'cip_recto' => $request->file('cip_recto'),
                'photo_client' => $request->file('photo_client'),
                'droit_taxi' => $request->file('droit_taxi'),
            ],
            $request->user()
        );

        return redirect()
            ->route('admin.clients.inscription', ['dossier' => $dossier, 'step' => 3])
            ->with('success', 'Informations du client enregistrées en brouillon.');
    }

    public function saveStep3(Step3GarantRequest $request, Dossier $dossier): RedirectResponse
    {
        $this->onboarding->saveStep3(
            $dossier,
            $request->validated(),
            [
                'cip_garant' => $request->file('cip_garant'),
                'photo_garant' => $request->file('photo_garant'),
            ],
            $request->user()
        );

        return redirect()
            ->route('admin.clients.inscription', ['dossier' => $dossier, 'step' => 4])
            ->with('success', 'Informations du garant enregistrées en brouillon.');
    }

    public function saveStep4(Step4MotoRequest $request, Dossier $dossier): RedirectResponse
    {
        $this->onboarding->saveStep4(
            $dossier,
            $request->validated(),
            [
                'carte_grise' => $request->file('carte_grise'),
                'photo_moto_thermiq' => $request->file('photo_moto_thermiq'),
                'convention_vente' => $request->file('convention_vente'),
                'cip_ancien_proprietaire' => $request->file('cip_ancien_proprietaire'),
            ],
            $request->user()
        );

        return redirect()
            ->route('admin.clients.inscription', ['dossier' => $dossier, 'step' => 5])
            ->with('success', 'Informations de la moto thermique enregistrées en brouillon.');
    }

    public function saveStep5(Step5ContractRequest $request, Dossier $dossier): RedirectResponse
    {
        $this->onboarding->saveStep5($dossier, $request->validated());

        return redirect()
            ->route('admin.clients.inscription', ['dossier' => $dossier, 'step' => 6])
            ->with('success', 'Paramètres du contrat enregistrés en brouillon.');
    }

    public function submit(Request $request, Dossier $dossier): RedirectResponse
    {
        $validated = $request->validate([
            'avis_accueil' => ['nullable', 'string', 'max:2000'],
            'visite_agent_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $this->onboarding->finalizeAccueilDraft(
            $dossier,
            $request->user(),
            $validated['avis_accueil'] ?? null,
            ! empty($validated['visite_agent_id']) ? (int) $validated['visite_agent_id'] : null,
        );

        $dossier->refresh();

        return redirect()
            ->route('admin.dossiers.show', $dossier)
            ->with('success', $dossier->statut === DossierStatut::Incomplet
                ? "Le dossier {$dossier->numero} est enregistré comme incomplet."
                : ($dossier->visite_agent_id
                    ? "Le dossier {$dossier->numero} est enregistré comme Brouillon et affecté à un agent Visite."
                    : "Le dossier {$dossier->numero} est enregistré comme Brouillon."));
    }

    private function resolveMaxReachableStep(?Dossier $dossier): int
    {
        if (! $dossier) {
            return 1;
        }

        if (! $dossier->client_id) {
            return 2;
        }

        if (! $dossier->garant_id) {
            return 3;
        }

        if (! $dossier->moto_thermiq_id) {
            return 4;
        }

        if (! $dossier->contract_type_id) {
            return 5;
        }

        return 6;
    }
}
