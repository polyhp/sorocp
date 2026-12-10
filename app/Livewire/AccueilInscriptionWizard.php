<?php

namespace App\Livewire;

use App\Enums\DocumentType;
use App\Enums\DossierEtapeAvis;
use App\Enums\DossierStatut;
use App\Jobs\ExtractCarteGriseOcrJob;
use App\Models\Client;
use App\Models\ContractType;
use App\Models\Dossier;
use App\Models\DossierAvis;
use App\Models\Garant;
use App\Models\MotoThermiq;
use App\Models\User;
use App\Services\CarteGriseOcrService;
use App\Services\DossierOnboardingService;
use App\Services\PaymentCalendar;
use App\Services\SecureDocumentStorage;
use App\Support\SorocCache;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class AccueilInscriptionWizard extends Component
{
    use WithFileUploads;

    public int $step = 1;

    public ?int $dossierId = null;

    public ?string $dossierNumero = null;

    public ?string $lastSavedAt = null;

    // Étape 1 : Éligibilité & Identité du client + Droit taxi
    public bool $possede_moto_thermiq = true;

    public bool $a_droit_taxi = true;

    public string $nom = '';

    public string $prenom = '';

    public string $date_naissance = '';

    public string $telephone = '';

    public string $adresse = '';

    public string $cip = '';

    public string $numero_droit_taxi = '';

    public string $date_expiration_droit_taxi = '';

    public ?TemporaryUploadedFile $droitTaxiFile = null;

    public ?TemporaryUploadedFile $photoClientFile = null;

    public ?TemporaryUploadedFile $cipRectoFile = null;

    // Étape 3 : Garant
    public string $garant_nom = '';

    public string $garant_prenom = '';

    public string $garant_date_naissance = '';

    public string $garant_telephone = '';

    public string $garant_lien_avec_client = '';

    public string $garant_profession = '';

    public string $garant_cip = '';

    public string $garant_lieu_travail = '';

    public bool $sameAsClientAddress = false;

    public string $garant_adresse = '';

    public ?TemporaryUploadedFile $cipGarantFile = null;

    public ?TemporaryUploadedFile $photoGarantFile = null;

    // Étape 4 : Moto thermique & formule de contrat
    public string $modele = '';

    public string $immatriculation = '';

    public string $numero_chassis = '';

    public string $etat_acquisition = 'premiere_main';

    public bool $carte_grise_ancien_proprietaire = false;

    public string $nom_ancien_proprietaire = '';

    public ?TemporaryUploadedFile $carteGriseFile = null;

    public ?TemporaryUploadedFile $photoMotoThermiqFile = null;

    public ?TemporaryUploadedFile $conventionVenteFile = null;

    public ?TemporaryUploadedFile $cipAncienProprietaireFile = null;

    public ?string $ocrToken = null;

    public string $ocrStatus = 'idle';

    public ?string $ocrMessage = null;

    public bool $immatriculationNeedsVerification = false;

    public bool $numeroChassisNeedsVerification = false;

    public ?int $contract_type_id = null;

    public int $acompte = 0;

    public string $date_signature = '';

    public string $date_debut = '';

    // Étape 5 : Avis de l'accueil
    public string $avis_accueil = '';

    public ?int $visite_agent_id = null;

    public function mount(?int $dossierId = null): void
    {
        $user = auth()->user();
        abort_unless($user && $user->can('clients.creer'), 403);

        $contractTypes = SorocCache::activeContractTypes();
        $defaultContract = $contractTypes->first();
        $calendar = app(PaymentCalendar::class);

        $this->date_signature = now()->toDateString();
        $this->date_debut = $calendar->defaultStartDate($this->date_signature)->toDateString();
        $this->contract_type_id = $defaultContract?->id;

        if ($dossierId !== null) {
            $dossier = Dossier::query()
                ->with(['client', 'garant', 'motoThermiq', 'contractType', 'activeDocuments', 'avis'])
                ->findOrFail($dossierId);

            Gate::authorize('update', $dossier);

            $this->hydrateFromDossier($dossier);
        }
    }

    public function updatedTelephone(string $value): void
    {
        $this->resetErrorBag('telephone');
        $trimmed = trim($value);

        if ($trimmed === '') {
            return;
        }

        $currentClientId = $this->currentDossier()?->client_id;
        $exists = Client::query()
            ->where('telephone', $trimmed)
            ->when($currentClientId !== null, fn ($q) => $q->whereKeyNot($currentClientId))
            ->exists();

        if ($exists) {
            $this->addError('telephone', 'Doublon détecté : ce numéro de téléphone est déjà utilisé par un autre client.');
        }
    }

    public function updatedCip(string $value): void
    {
        $this->resetErrorBag('cip');
        $trimmed = trim($value);

        if ($trimmed === '') {
            return;
        }

        $currentClientId = $this->currentDossier()?->client_id;
        $exists = Client::query()
            ->where('cip_hash', Client::hashCip($trimmed))
            ->when($currentClientId !== null, fn ($q) => $q->whereKeyNot($currentClientId))
            ->exists();

        if ($exists) {
            $this->addError('cip', 'Doublon détecté : ce numéro CIP est déjà enregistré pour un autre client.');
        }
    }

    public function updatedGarantCip(string $value): void
    {
        $this->resetErrorBag('garant_cip');

        if (trim($value) !== '' && trim($this->cip) !== '' && Client::hashCip($value) === Client::hashCip($this->cip)) {
            $this->addError('garant_cip', 'Le numéro CIP du garant doit être différent de celui du client.');
        }
    }

    public function updatedImmatriculation(string $value): void
    {
        $this->immatriculationNeedsVerification = false;
        $this->checkImmatriculationDuplicate($value);
    }

    public function updatedNumeroChassis(string $value): void
    {
        $this->numeroChassisNeedsVerification = false;
        $this->checkNumeroChassisDuplicate($value);
    }

    public function updatedCarteGriseFile(): void
    {
        if (! $this->carteGriseFile instanceof TemporaryUploadedFile) {
            return;
        }

        $realPath = $this->carteGriseFile->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            return;
        }

        $bytes = file_get_contents($realPath);
        if (! is_string($bytes) || $bytes === '') {
            return;
        }

        $mime = (string) ($this->carteGriseFile->getMimeType() ?: 'image/jpeg');
        $disk = (string) config('soroc.documents.disk', 'local');
        $tempPath = 'ocr-temp/'.Str::uuid()->toString().'.bin';

        Storage::disk($disk)->put($tempPath, $bytes);

        $this->dispatchCarteGriseOcr($tempPath, $disk, $mime);
    }

    public function runCarteGriseOcrFromExisting(): void
    {
        $dossier = $this->currentDossier();
        $carteGriseDoc = $dossier?->activeDocuments
            ->first(fn ($doc): bool => ($doc->type instanceof DocumentType ? $doc->type->value : (string) $doc->type) === DocumentType::CarteGrise->value);

        if (! $carteGriseDoc) {
            return;
        }

        $disk = (string) config('soroc.documents.disk', 'local');
        $mime = strtolower((string) $carteGriseDoc->format) === 'webp' ? 'image/webp' : 'image/jpeg';

        $this->dispatchCarteGriseOcr($carteGriseDoc->chemin_prive, $disk, $mime);
    }

    public function pollCarteGriseOcr(): void
    {
        if (! $this->ocrToken || $this->ocrStatus !== 'pending') {
            return;
        }

        $state = CarteGriseOcrService::getJobState($this->ocrToken);

        if (! $state || ($state['status'] ?? 'pending') === 'pending') {
            return;
        }

        $this->ocrStatus = (string) ($state['status'] ?? 'failed');
        $this->ocrMessage = (string) ($state['message'] ?? '');

        $extractedImmat = $state['immatriculation'] ?? null;
        if (is_string($extractedImmat) && $extractedImmat !== '' && (trim($this->immatriculation) === '' || $this->immatriculationNeedsVerification)) {
            $this->immatriculation = $extractedImmat;
            $this->immatriculationNeedsVerification = true;
            $this->checkImmatriculationDuplicate($extractedImmat);
        }

        $extractedChassis = $state['numero_chassis'] ?? null;
        if (is_string($extractedChassis) && $extractedChassis !== '' && (trim($this->numero_chassis) === '' || $this->numeroChassisNeedsVerification)) {
            $this->numero_chassis = $extractedChassis;
            $this->numeroChassisNeedsVerification = true;
            $this->checkNumeroChassisDuplicate($extractedChassis);
        }

        $this->dispatch(
            'carte-grise-ocr-completed',
            status: $this->ocrStatus,
            immatriculation: $this->immatriculation,
            numero_chassis: $this->numero_chassis,
        );
    }

    public function confirmOcrField(string $field): void
    {
        if ($field === 'immatriculation') {
            $this->immatriculationNeedsVerification = false;
        } elseif ($field === 'numero_chassis') {
            $this->numeroChassisNeedsVerification = false;
        }
    }

    private function dispatchCarteGriseOcr(string $storagePath, string $disk, string $mime): void
    {
        $this->ocrToken = Str::uuid()->toString();
        $this->ocrStatus = 'pending';
        $this->ocrMessage = 'Analyse OCR de la carte grise en cours...';

        CarteGriseOcrService::putJobState($this->ocrToken, [
            'status' => 'pending',
            'immatriculation' => null,
            'numero_chassis' => null,
            'message' => $this->ocrMessage,
        ]);

        ExtractCarteGriseOcrJob::dispatch(
            $this->ocrToken,
            $storagePath,
            $disk,
            $mime,
            auth()->id(),
        );

        // Si le driver de file est synchrone, applique immédiatement le résultat en cache
        $this->pollCarteGriseOcr();
    }

    private function checkImmatriculationDuplicate(string $value): void
    {
        $this->resetErrorBag('immatriculation');
        $normalized = strtoupper(trim($value));

        if ($normalized === '') {
            return;
        }

        $currentMotoId = $this->currentDossier()?->moto_thermiq_id;
        $exists = MotoThermiq::query()
            ->where('immatriculation', $normalized)
            ->when($currentMotoId !== null, fn ($q) => $q->whereKeyNot($currentMotoId))
            ->exists();

        if ($exists) {
            $this->addError('immatriculation', 'Doublon détecté : cette plaque d\'immatriculation est déjà enregistrée sur un autre dossier.');
        }
    }

    private function checkNumeroChassisDuplicate(string $value): void
    {
        $this->resetErrorBag('numero_chassis');
        $normalized = strtoupper(trim($value));

        if ($normalized === '') {
            return;
        }

        $currentMotoId = $this->currentDossier()?->moto_thermiq_id;
        $exists = MotoThermiq::query()
            ->where('numero_chassis', $normalized)
            ->when($currentMotoId !== null, fn ($q) => $q->whereKeyNot($currentMotoId))
            ->exists();

        if ($exists) {
            $this->addError('numero_chassis', 'Doublon détecté : ce numéro de châssis est déjà enregistré sur un autre dossier.');
        }
    }

    public function updatedSameAsClientAddress(bool $value): void
    {
        if (! $value) {
            return;
        }

        $this->garant_adresse = $this->adresse;
    }

    public function autoSaveDraft(): void
    {
        $actor = $this->actingUser();
        $dossier = $this->ensureDraftDossier($actor);

        if ($this->step === 1 || $this->nom !== '' || $this->prenom !== '' || $this->cip !== '') {
            $this->persistPartialClientAndDocs($dossier, $actor);
        }

        if ($this->step === 3 || $this->garant_nom !== '' || $this->garant_prenom !== '') {
            $this->persistPartialGarantAndDocs($dossier, $actor);
        }

        if ($this->step === 4 || $this->immatriculation !== '' || $this->numero_chassis !== '') {
            $this->persistPartialMotoAndContract($dossier, $actor);
        }

        if ($this->step === 5 && trim($this->avis_accueil) !== '') {
            $this->persistAccueilAvis($dossier, $actor);
        }

        $this->lastSavedAt = now()->format('H:i:s');
    }

    public function nextStep(): void
    {
        $actor = $this->actingUser();
        $this->validateCurrentStep();

        $dossier = $this->ensureDraftDossier($actor);

        match ($this->step) {
            1 => $this->persistPartialClientAndDocs($dossier, $actor),
            2 => null,
            3 => $this->persistPartialGarantAndDocs($dossier, $actor),
            4 => $this->persistPartialMotoAndContract($dossier, $actor),
            5 => $this->persistAccueilAvis($dossier, $actor),
            default => null,
        };

        $this->lastSavedAt = now()->format('H:i:s');

        if ($this->step < 6) {
            $this->step++;
        }
    }

    public function previousStep(): void
    {
        $this->autoSaveDraft();

        if ($this->step > 1) {
            $this->step--;
        }
    }

    public function goToStep(int $target): void
    {
        if ($target < 1 || $target > 6) {
            return;
        }

        if ($target > $this->step) {
            $this->validateCurrentStep();
            $this->autoSaveDraft();
        } else {
            $this->autoSaveDraft();
        }

        $this->step = $target;
    }

    public function saveDraftFinal(): void
    {
        $actor = $this->actingUser();
        $this->validate([
            'visite_agent_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $dossier = $this->ensureDraftDossier($actor);

        $this->persistPartialClientAndDocs($dossier, $actor);
        $this->persistPartialGarantAndDocs($dossier, $actor);
        $this->persistPartialMotoAndContract($dossier, $actor);

        $dossier->refresh()->loadMissing(['client', 'garant', 'motoThermiq', 'contractType', 'activeDocuments']);
        $missingDocuments = app(DossierOnboardingService::class)->missingDocuments($dossier);
        if ($missingDocuments !== []) {
            $this->visite_agent_id = null;
        }

        $dossier = app(DossierOnboardingService::class)->finalizeAccueilDraft(
            $dossier,
            $actor,
            $this->avis_accueil,
            $this->visite_agent_id,
        );

        session()->flash(
            'success',
            $dossier->statut === DossierStatut::Brouillon
                ? ($this->visite_agent_id
                    ? "Le dossier {$dossier->numero} est Brouillon et a été affecté à l'agent Visite."
                    : "Le dossier {$dossier->numero} est enregistré comme Brouillon.")
                : "Le dossier {$dossier->numero} a été rangé parmi les dossiers Incomplets, sans visite à effectuer."
        );

        $this->redirectRoute('admin.dossiers.show', ['dossier' => $dossier], navigate: false);
    }

    public function render(): View
    {
        $dossier = $this->currentDossier();
        $activeDocs = $dossier?->activeDocuments
            ->keyBy(fn ($doc) => $doc->type instanceof DocumentType ? $doc->type->value : (string) $doc->type)
            ?? collect();
        $missingDocuments = $dossier
            ? app(DossierOnboardingService::class)->missingDocuments($dossier)
            : [];

        $contractTypes = SorocCache::activeContractTypes();
        $selectedContract = $contractTypes->firstWhere('id', $this->contract_type_id);

        return view('livewire.accueil-inscription-wizard', [
            'dossier' => $dossier,
            'activeDocs' => $activeDocs,
            'missingDocuments' => $missingDocuments,
            'contractTypes' => $contractTypes,
            'selectedContract' => $selectedContract,
            'visiteurs' => User::permission('dossiers.visite.soumettre')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'minimumAge' => (int) config('soroc.minimum_age', 18),
            'steps' => [
                1 => 'Client & Droit taxi',
                2 => 'À définir lors de la visite',
                3 => 'Garant',
                4 => 'Moto thermique & formule',
                5 => 'Avis de l\'accueil',
                6 => 'Récapitulatif',
            ],
        ]);
    }

    private function actingUser(): User
    {
        /** @var User|null $user */
        $user = auth()->user();
        abort_unless($user && $user->can('clients.creer'), 403);

        return $user;
    }

    private function currentDossier(): ?Dossier
    {
        if (! $this->dossierId) {
            return null;
        }

        return Dossier::query()
            ->with(['client', 'garant', 'motoThermiq', 'contractType', 'activeDocuments', 'avis'])
            ->find($this->dossierId);
    }

    private function ensureDraftDossier(User $actor): Dossier
    {
        if ($this->dossierId) {
            $existing = Dossier::query()->findOrFail($this->dossierId);
            Gate::authorize('update', $existing);

            if ($existing->possede_moto_thermiq !== $this->possede_moto_thermiq || $existing->a_droit_taxi !== $this->a_droit_taxi) {
                $existing->update([
                    'possede_moto_thermiq' => $this->possede_moto_thermiq,
                    'a_droit_taxi' => $this->a_droit_taxi,
                ]);
            }

            return $existing;
        }

        $dossier = DB::transaction(fn (): Dossier => Dossier::create([
            'numero' => Dossier::generateNumero('DOS', 5),
            'possede_moto_thermiq' => $this->possede_moto_thermiq,
            'a_droit_taxi' => $this->a_droit_taxi,
            'statut' => DossierStatut::Brouillon,
            'agent_id' => $actor->id,
        ]));

        $this->dossierId = $dossier->id;
        $this->dossierNumero = $dossier->numero;

        return $dossier;
    }

    private function validateCurrentStep(): void
    {
        $minAgeCutoff = now()->subYears((int) config('soroc.minimum_age', 18))->toDateString();
        $maxKb = (int) config('soroc.documents.max_size_kb', 5120);
        $dossier = $this->currentDossier();
        $currentClientId = $dossier?->client_id;
        $currentMotoId = $dossier?->moto_thermiq_id;

        if ($this->step === 1) {
            $this->validate([
                'possede_moto_thermiq' => ['boolean'],
                'a_droit_taxi' => ['boolean'],
                'nom' => ['nullable', 'string', 'max:100'],
                'prenom' => ['nullable', 'string', 'max:100'],
                'date_naissance' => ['nullable', 'date', "before_or_equal:{$minAgeCutoff}"],
                'telephone' => [
                    'nullable',
                    'string',
                    'max:30',
                    Rule::unique('clients', 'telephone')->ignore($currentClientId),
                ],
                'adresse' => ['nullable', 'string', 'max:255'],
                'cip' => ['nullable', 'string', 'max:50'],
                'numero_droit_taxi' => ['nullable', 'string', 'max:80'],
                'date_expiration_droit_taxi' => ['nullable', 'date'],
                'droitTaxiFile' => ['nullable', 'file', "max:{$maxKb}"],
                'photoClientFile' => ['nullable', 'file', "max:{$maxKb}"],
                'cipRectoFile' => ['nullable', 'file', "max:{$maxKb}"],
            ], [
                'telephone.unique' => 'Doublon détecté : ce numéro de téléphone est déjà utilisé par un autre client.',
            ]);

            $cipDup = trim($this->cip) !== ''
                && Client::query()
                    ->where('cip_hash', Client::hashCip($this->cip))
                    ->when($currentClientId !== null, fn ($q) => $q->whereKeyNot($currentClientId))
                    ->exists();

            if ($cipDup) {
                $this->addError('cip', 'Doublon détecté : ce numéro CIP est déjà enregistré pour un autre client.');
                throw ValidationException::withMessages([
                    'cip' => 'Doublon détecté : ce numéro CIP est déjà enregistré pour un autre client.',
                ]);
            }
        } elseif ($this->step === 3) {
            $this->validate([
                'garant_nom' => ['nullable', 'string', 'max:100'],
                'garant_prenom' => ['nullable', 'string', 'max:100'],
                'garant_date_naissance' => ['nullable', 'date', "before_or_equal:{$minAgeCutoff}"],
                'garant_telephone' => ['nullable', 'string', 'max:30'],
                'garant_lien_avec_client' => ['nullable', 'string', 'max:80'],
                'garant_profession' => ['nullable', 'string', 'max:120'],
                'garant_cip' => ['nullable', 'string', 'max:50'],
                'garant_lieu_travail' => ['nullable', 'string', 'max:255'],
                'garant_adresse' => ['nullable', 'string', 'max:255'],
                'cipGarantFile' => ['nullable', 'file', "max:{$maxKb}"],
                'photoGarantFile' => ['nullable', 'file', "max:{$maxKb}"],
            ]);

            if (trim($this->cip) !== '' && trim($this->garant_cip) !== '' && Client::hashCip($this->garant_cip) === Client::hashCip($this->cip)) {
                $this->addError('garant_cip', 'Le numéro CIP du garant doit être différent de celui du client.');
                throw ValidationException::withMessages([
                    'garant_cip' => 'Le numéro CIP du garant doit être différent de celui du client.',
                ]);
            }
        } elseif ($this->step === 4) {
            $this->immatriculation = strtoupper(trim($this->immatriculation));
            $this->numero_chassis = strtoupper(trim($this->numero_chassis));

            $this->validate([
                'modele' => ['nullable', 'string', 'max:120'],
                'immatriculation' => [
                    'nullable',
                    'string',
                    'max:50',
                    Rule::unique('motos_thermiq', 'immatriculation')->ignore($currentMotoId),
                ],
                'numero_chassis' => [
                    'nullable',
                    'string',
                    'max:80',
                    Rule::unique('motos_thermiq', 'numero_chassis')->ignore($currentMotoId),
                ],
                'etat_acquisition' => ['nullable', Rule::in(['premiere_main', 'deuxieme_main'])],
                'nom_ancien_proprietaire' => [
                    'nullable',
                    'string',
                    'max:150',
                ],
                'carteGriseFile' => ['nullable', 'file', "max:{$maxKb}"],
                'photoMotoThermiqFile' => ['nullable', 'file', "max:{$maxKb}"],
                'conventionVenteFile' => ['nullable', 'file', "max:{$maxKb}"],
                'cipAncienProprietaireFile' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
                'contract_type_id' => ['nullable', 'integer', Rule::exists('contract_types', 'id')->where('est_actif', true)],
                'acompte' => ['nullable', 'integer', 'min:0'],
                'date_signature' => ['nullable', 'date'],
                'date_debut' => [
                    'nullable',
                    'date',
                    Rule::when(filled($this->date_signature), ['after_or_equal:date_signature']),
                ],
            ], [
                'immatriculation.unique' => 'Doublon détecté : cette plaque d\'immatriculation est déjà enregistrée.',
                'numero_chassis.unique' => 'Doublon détecté : ce numéro de châssis est déjà enregistré.',
            ]);
        } elseif ($this->step === 5) {
            $this->validate([
                'avis_accueil' => ['nullable', 'string', 'max:2000'],
            ]);
        }
    }

    private function persistPartialClientAndDocs(Dossier $dossier, User $actor): void
    {
        $clientData = [
            $this->nom,
            $this->prenom,
            $this->date_naissance,
            $this->telephone,
            $this->adresse,
            $this->cip,
            $this->numero_droit_taxi,
            $this->date_expiration_droit_taxi,
        ];
        $hasClientUpload = $this->droitTaxiFile || $this->photoClientFile || $this->cipRectoFile;

        if (! $hasClientUpload && collect($clientData)->every(fn (string $value): bool => trim($value) === '')) {
            return;
        }

        $currentClientId = $dossier->client_id;
        $dupTel = trim($this->telephone) !== ''
            && Client::query()->where('telephone', trim($this->telephone))->when($currentClientId, fn ($q) => $q->whereKeyNot($currentClientId))->exists();
        $dupCip = trim($this->cip) !== ''
            && Client::query()->where('cip_hash', Client::hashCip($this->cip))->when($currentClientId, fn ($q) => $q->whereKeyNot($currentClientId))->exists();

        if ($dupTel || $dupCip) {
            return;
        }

        DB::transaction(function () use ($dossier, $actor): void {
            $attrs = [
                'nom' => filled($this->nom) ? trim($this->nom) : null,
                'prenom' => filled($this->prenom) ? trim($this->prenom) : null,
                'date_naissance' => $this->date_naissance ?: null,
                'telephone' => filled($this->telephone) ? trim($this->telephone) : null,
                'adresse' => filled($this->adresse) ? trim($this->adresse) : null,
                'cip' => filled($this->cip) ? trim($this->cip) : null,
                'numero_droit_taxi' => filled($this->numero_droit_taxi) ? trim($this->numero_droit_taxi) : null,
                'date_expiration_droit_taxi' => $this->date_expiration_droit_taxi ?: null,
            ];

            if ($dossier->client) {
                $dossier->client->update($attrs);
            } else {
                $client = Client::create($attrs);
                $dossier->update(['client_id' => $client->id]);
                $dossier->setRelation('client', $client);
            }

            $this->storeUpload($dossier, DocumentType::DroitTaxi, 'droitTaxiFile', $actor);
            $this->storeUpload($dossier, DocumentType::PhotoClient, 'photoClientFile', $actor);
            $this->storeUpload($dossier, DocumentType::CipClientRecto, 'cipRectoFile', $actor);
        });
    }

    private function persistPartialGarantAndDocs(Dossier $dossier, User $actor): void
    {
        $garantData = [
            $this->garant_nom,
            $this->garant_prenom,
            $this->garant_date_naissance,
            $this->garant_telephone,
            $this->garant_lien_avec_client,
            $this->garant_profession,
            $this->garant_cip,
            $this->garant_lieu_travail,
            $this->garant_adresse,
        ];
        $hasGarantUpload = $this->cipGarantFile || $this->photoGarantFile;

        if (! $hasGarantUpload && collect($garantData)->every(fn (string $value): bool => trim($value) === '')) {
            return;
        }

        DB::transaction(function () use ($dossier, $actor): void {
            $client = $this->ensureClientForDossier($dossier);
            $resolvedAdresse = $this->sameAsClientAddress && trim($this->garant_adresse) === ''
                ? $this->adresse
                : trim($this->garant_adresse);

            $attrs = [
                'client_id' => $client->id,
                'nom' => filled($this->garant_nom) ? trim($this->garant_nom) : null,
                'prenom' => filled($this->garant_prenom) ? trim($this->garant_prenom) : null,
                'date_naissance' => $this->garant_date_naissance ?: null,
                'telephone' => filled($this->garant_telephone) ? trim($this->garant_telephone) : null,
                'adresse' => filled($resolvedAdresse) ? $resolvedAdresse : null,
                'lieu_travail' => filled($this->garant_lieu_travail) ? trim($this->garant_lieu_travail) : null,
                'meme_adresse_client' => $this->sameAsClientAddress,
                'lien_avec_client' => filled($this->garant_lien_avec_client) ? trim($this->garant_lien_avec_client) : null,
                'profession' => trim($this->garant_profession) ?: null,
                'cip' => filled($this->garant_cip) ? trim($this->garant_cip) : null,
            ];

            if ($dossier->garant) {
                $dossier->garant->update($attrs);
                $garant = $dossier->garant;
            } else {
                $garant = Garant::create($attrs);
                $dossier->update(['garant_id' => $garant->id]);
                $dossier->setRelation('garant', $garant);
            }

            $this->storeUpload($dossier, DocumentType::CipGarant, 'cipGarantFile', $actor);
            $this->storeUpload($dossier, DocumentType::PhotoGarant, 'photoGarantFile', $actor);
        });
    }

    private function persistPartialMotoAndContract(Dossier $dossier, User $actor): void
    {
        $immat = strtoupper(trim($this->immatriculation));
        $chassis = strtoupper(trim($this->numero_chassis));
        $currentMotoId = $dossier->moto_thermiq_id;
        $hasMotoData = collect([
            $this->modele,
            $immat,
            $chassis,
            $this->nom_ancien_proprietaire,
        ])->contains(fn (string $value): bool => trim($value) !== '')
            || $this->etat_acquisition === 'deuxieme_main'
            || $this->carteGriseFile
            || $this->photoMotoThermiqFile
            || $this->conventionVenteFile
            || $this->cipAncienProprietaireFile;

        $dup = ($immat !== '' || $chassis !== '')
            && MotoThermiq::query()
                ->where(fn ($q) => $q
                    ->when($immat !== '', fn ($q) => $q->where('immatriculation', $immat))
                    ->when($chassis !== '', fn ($q) => $q->orWhere('numero_chassis', $chassis)))
                ->when($currentMotoId !== null, fn ($q) => $q->whereKeyNot($currentMotoId))
                ->exists();

        if ($dup || (! $hasMotoData && ! $this->contract_type_id)) {
            return;
        }

        DB::transaction(function () use ($dossier, $actor, $immat, $chassis, $hasMotoData): void {
            $client = $hasMotoData ? $this->ensureClientForDossier($dossier) : $dossier->client;
            $isSecondHand = $this->etat_acquisition === 'deuxieme_main';

            if ($hasMotoData && $client) {
                $motoAttrs = [
                    'client_id' => $client->id,
                    'modele' => filled($this->modele) ? trim($this->modele) : null,
                    'immatriculation' => $immat !== '' ? $immat : null,
                    'numero_chassis' => $chassis !== '' ? $chassis : null,
                    'etat_acquisition' => $this->etat_acquisition ?: null,
                    'carte_grise_ancien_proprietaire' => $isSecondHand && $this->carte_grise_ancien_proprietaire,
                    'nom_ancien_proprietaire' => $isSecondHand && filled($this->nom_ancien_proprietaire)
                        ? trim($this->nom_ancien_proprietaire)
                        : null,
                ];

                if ($dossier->motoThermiq) {
                    $dossier->motoThermiq->update($motoAttrs);
                } else {
                    $moto = MotoThermiq::create($motoAttrs);
                    $dossier->update(['moto_thermiq_id' => $moto->id]);
                }

                $this->storeUpload($dossier, DocumentType::CarteGrise, 'carteGriseFile', $actor);
                $this->storeUpload($dossier, DocumentType::PhotoMotoThermiq, 'photoMotoThermiqFile', $actor);
                $this->storeUpload($dossier, DocumentType::ConventionVente, 'conventionVenteFile', $actor);
                $this->storeUpload($dossier, DocumentType::CipAncienProprietaire, 'cipAncienProprietaireFile', $actor);
            }

            if ($hasMotoData && $this->contract_type_id) {
                $contractType = ContractType::query()->find($this->contract_type_id);
                if ($contractType) {
                    $dateDebut = $this->date_debut ?: $this->date_signature ?: now()->toDateString();
                    $dateFinEstimee = app(PaymentCalendar::class)->calculateEndDate($dateDebut, $contractType->jours_payants);

                    $dossier->update([
                        'contract_type_id' => $contractType->id,
                        'prix_journalier_fige' => $contractType->prix_journalier_actuel,
                        'acompte' => max(0, $this->acompte),
                        'date_signature' => $this->date_signature ?: null,
                        'date_debut' => $dateDebut,
                        'date_fin_estimee' => $dateFinEstimee->toDateString(),
                    ]);
                }
            }
        });
    }

    private function ensureClientForDossier(Dossier $dossier): Client
    {
        if ($dossier->client) {
            return $dossier->client;
        }

        $client = Client::create();
        $dossier->update(['client_id' => $client->id]);
        $dossier->setRelation('client', $client);

        return $client;
    }

    private function persistAccueilAvis(Dossier $dossier, User $actor): void
    {
        $contenu = trim($this->avis_accueil);

        if ($contenu === '') {
            return;
        }

        $latest = DossierAvis::query()
            ->where('dossier_id', $dossier->id)
            ->where('etape', DossierEtapeAvis::Accueil->value)
            ->latest('id')
            ->first();

        if ($latest && $latest->contenu === $contenu) {
            return;
        }

        DossierAvis::create([
            'dossier_id' => $dossier->id,
            'user_id' => $actor->id,
            'etape' => DossierEtapeAvis::Accueil,
            'role_name' => $actor->getRoleNames()->first() ?? 'accueil',
            'decision' => 'brouillon_enregistre',
            'contenu' => $contenu,
        ]);
    }

    private function storeUpload(Dossier $dossier, DocumentType $type, string $property, User $actor): void
    {
        $file = $this->{$property};

        if (! $file instanceof TemporaryUploadedFile) {
            return;
        }

        $existing = $dossier->activeDocuments()->where('type', $type->value)->latest('id')->first();
        app(SecureDocumentStorage::class)->storeForDossier($dossier, $type, $file, $actor, $existing);

        $this->{$property} = null;
    }

    private function hydrateFromDossier(Dossier $dossier): void
    {
        $this->dossierId = $dossier->id;
        $this->dossierNumero = $dossier->numero;
        $this->possede_moto_thermiq = (bool) $dossier->possede_moto_thermiq;
        $this->a_droit_taxi = (bool) $dossier->a_droit_taxi;
        $this->visite_agent_id = $dossier->visite_agent_id;

        if ($dossier->client) {
            $c = $dossier->client;
            $this->nom = (string) $c->nom;
            $this->prenom = (string) $c->prenom;
            $this->date_naissance = $c->date_naissance?->toDateString() ?? '';
            $this->telephone = (string) $c->telephone;
            $this->adresse = (string) $c->adresse;
            $this->cip = (string) $c->cip;
            $this->numero_droit_taxi = (string) $c->numero_droit_taxi;
            $this->date_expiration_droit_taxi = $c->date_expiration_droit_taxi?->toDateString() ?? '';
        }

        if ($dossier->garant) {
            $g = $dossier->garant;
            $this->garant_nom = (string) $g->nom;
            $this->garant_prenom = (string) $g->prenom;
            $this->garant_date_naissance = $g->date_naissance?->toDateString() ?? '';
            $this->garant_telephone = (string) $g->telephone;
            $this->garant_lien_avec_client = (string) $g->lien_avec_client;
            $this->garant_profession = (string) ($g->profession ?? '');
            $this->garant_cip = (string) $g->cip;
            $this->garant_lieu_travail = (string) ($g->lieu_travail ?? '');
            $this->sameAsClientAddress = (bool) $g->meme_adresse_client;
            $this->garant_adresse = (string) $g->adresse;
        }

        if ($dossier->motoThermiq) {
            $m = $dossier->motoThermiq;
            $this->modele = (string) $m->modele;
            $this->immatriculation = (string) $m->immatriculation;
            $this->numero_chassis = (string) $m->numero_chassis;
            $this->etat_acquisition = (string) $m->etat_acquisition;
            $this->carte_grise_ancien_proprietaire = (bool) $m->carte_grise_ancien_proprietaire;
            $this->nom_ancien_proprietaire = (string) ($m->nom_ancien_proprietaire ?? '');
        }

        if ($dossier->contract_type_id) {
            $this->contract_type_id = $dossier->contract_type_id;
        }
        $this->acompte = (int) ($dossier->acompte ?? 0);
        if ($dossier->date_signature) {
            $this->date_signature = $dossier->date_signature->toDateString();
        }
        if ($dossier->date_debut) {
            $this->date_debut = $dossier->date_debut->toDateString();
        }

        $avisAccueil = $dossier->avis
            ->where('etape', DossierEtapeAvis::Accueil)
            ->sortByDesc('id')
            ->first();
        if ($avisAccueil) {
            $this->avis_accueil = (string) $avisAccueil->contenu;
        }
    }
}
