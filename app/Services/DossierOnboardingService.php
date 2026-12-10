<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Enums\DossierEtapeAvis;
use App\Enums\DossierStatut;
use App\Models\Client;
use App\Models\ContractType;
use App\Models\Dossier;
use App\Models\DossierAvis;
use App\Models\Garant;
use App\Models\MotoThermiq;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DossierOnboardingService
{
    public function __construct(
        private readonly SecureDocumentStorage $documentStorage,
        private readonly PaymentCalendar $calendar,
    ) {}

    /**
     * Step 1: Create or update draft dossier with eligibility criteria.
     */
    public function saveStep1(?Dossier $dossier, array $validated, User $actor): Dossier
    {
        return DB::transaction(function () use ($dossier, $validated, $actor): Dossier {
            if ($dossier === null) {
                return Dossier::create([
                    'numero' => Dossier::generateNumero('DOS', 5),
                    'possede_moto_thermiq' => (bool) ($validated['possede_moto_thermiq'] ?? false),
                    'a_droit_taxi' => (bool) ($validated['a_droit_taxi'] ?? false),
                    'statut' => DossierStatut::Brouillon,
                    'agent_id' => $actor->id,
                ]);
            }

            $dossier->update([
                'possede_moto_thermiq' => (bool) ($validated['possede_moto_thermiq'] ?? false),
                'a_droit_taxi' => (bool) ($validated['a_droit_taxi'] ?? false),
                'agent_id' => $dossier->agent_id ?? $actor->id,
            ]);

            return $dossier;
        });
    }

    /**
     * Step 2: Create or update client details and store/replace client documents.
     *
     * @param  array<string, UploadedFile|null>  $files
     */
    public function saveStep2(Dossier $dossier, array $validated, array $files, User $actor): Dossier
    {
        return DB::transaction(function () use ($dossier, $validated, $files, $actor): Dossier {
            $attributes = [
                'nom' => $this->nullableTrim($validated['nom'] ?? null),
                'prenom' => $this->nullableTrim($validated['prenom'] ?? null),
                'date_naissance' => $validated['date_naissance'] ?? null,
                'telephone' => $this->nullableTrim($validated['telephone'] ?? null),
                'adresse' => $this->nullableTrim($validated['adresse'] ?? null),
                'cip' => $this->nullableTrim($validated['cip'] ?? null),
                'numero_droit_taxi' => $this->nullableTrim($validated['numero_droit_taxi'] ?? null),
                'date_expiration_droit_taxi' => $validated['date_expiration_droit_taxi'] ?? null,
            ];

            if ($dossier->client) {
                $dossier->client->update($attributes);
                $client = $dossier->client;
            } else {
                $client = Client::create($attributes);
                $dossier->update(['client_id' => $client->id]);
            }

            $this->storeOptionalDocument($dossier, DocumentType::CipClientRecto, $files['cip_recto'] ?? null, $actor);
            $this->storeOptionalDocument($dossier, DocumentType::PhotoClient, $files['photo_client'] ?? null, $actor);
            $this->storeOptionalDocument($dossier, DocumentType::DroitTaxi, $files['droit_taxi'] ?? null, $actor);

            $dossier->refresh();
            $this->syncIncompleteCompletion($dossier);

            return $dossier->fresh(['client.localisation', 'activeDocuments']);
        });
    }

    /**
     * Step 3: Create or update guarantor details and store/replace guarantor documents.
     *
     * @param  array<string, UploadedFile|null>  $files
     */
    public function saveStep3(Dossier $dossier, array $validated, array $files, User $actor): Dossier
    {
        return DB::transaction(function () use ($dossier, $validated, $files, $actor): Dossier {
            $client = $this->ensureClientForDossier($dossier);
            $sameAsClient = (bool) ($validated['meme_adresse_client'] ?? false);
            $resolvedAdresse = $sameAsClient && blank($validated['adresse'] ?? null)
                ? (string) ($client->adresse ?? '')
                : $this->nullableTrim($validated['adresse'] ?? null);

            $attributes = [
                'client_id' => $client->id,
                'nom' => $this->nullableTrim($validated['nom'] ?? null),
                'prenom' => $this->nullableTrim($validated['prenom'] ?? null),
                'date_naissance' => $validated['date_naissance'] ?? null,
                'telephone' => $this->nullableTrim($validated['telephone'] ?? null),
                'adresse' => $resolvedAdresse,
                'lieu_travail' => $this->nullableTrim($validated['lieu_travail'] ?? null),
                'meme_adresse_client' => $sameAsClient,
                'lien_avec_client' => $this->nullableTrim($validated['lien_avec_client'] ?? null),
                'profession' => $this->nullableTrim($validated['profession'] ?? null),
                'cip' => $this->nullableTrim($validated['cip'] ?? null),
            ];

            if ($dossier->garant) {
                $dossier->garant->update($attributes);
                $garant = $dossier->garant;
            } else {
                $garant = Garant::create($attributes);
                $dossier->update(['garant_id' => $garant->id]);
            }

            $this->storeOptionalDocument($dossier, DocumentType::CipGarant, $files['cip_garant'] ?? null, $actor);
            $this->storeOptionalDocument($dossier, DocumentType::PhotoGarant, $files['photo_garant'] ?? null, $actor);

            $dossier->refresh();
            $this->syncIncompleteCompletion($dossier);

            return $dossier->fresh(['garant.localisation', 'activeDocuments']);
        });
    }

    /**
     * Step 4: Create or update Thermiq motorcycle details and conditional documents.
     *
     * @param  array<string, UploadedFile|null>  $files
     */
    public function saveStep4(Dossier $dossier, array $validated, array $files, User $actor): Dossier
    {
        return DB::transaction(function () use ($dossier, $validated, $files, $actor): Dossier {
            $client = $this->ensureClientForDossier($dossier);
            $isSecondHand = ($validated['etat_acquisition'] ?? null) === 'deuxieme_main';
            $hasOldOwner = $isSecondHand && (bool) ($validated['carte_grise_ancien_proprietaire'] ?? false);

            $attributes = [
                'client_id' => $client->id,
                'modele' => $this->nullableTrim($validated['modele'] ?? null),
                'immatriculation' => filled($validated['immatriculation'] ?? null) ? strtoupper(trim((string) $validated['immatriculation'])) : null,
                'numero_chassis' => filled($validated['numero_chassis'] ?? null) ? strtoupper(trim((string) $validated['numero_chassis'])) : null,
                'etat_acquisition' => $validated['etat_acquisition'] ?? null,
                'carte_grise_ancien_proprietaire' => $hasOldOwner,
                'nom_ancien_proprietaire' => $hasOldOwner ? $this->nullableTrim($validated['nom_ancien_proprietaire'] ?? null) : null,
            ];

            if ($dossier->motoThermiq) {
                $dossier->motoThermiq->update($attributes);
            } else {
                $moto = MotoThermiq::create($attributes);
                $dossier->update(['moto_thermiq_id' => $moto->id]);
            }

            $this->storeOptionalDocument($dossier, DocumentType::CarteGrise, $files['carte_grise'] ?? null, $actor);
            $this->storeOptionalDocument($dossier, DocumentType::PhotoMotoThermiq, $files['photo_moto_thermiq'] ?? null, $actor);
            $this->storeOptionalDocument($dossier, DocumentType::ConventionVente, $files['convention_vente'] ?? null, $actor);
            $this->storeOptionalDocument($dossier, DocumentType::CipAncienProprietaire, $files['cip_ancien_proprietaire'] ?? null, $actor);

            $dossier->refresh();
            $this->syncIncompleteCompletion($dossier);

            return $dossier->fresh(['motoThermiq', 'activeDocuments']);
        });
    }

    /**
     * Step 5: Save contract type, frozen daily price, deposit, signature & start date.
     */
    public function saveStep5(Dossier $dossier, array $validated): Dossier
    {
        if (blank($validated['contract_type_id'] ?? null)) {
            return $dossier->fresh(['contractType']);
        }

        return DB::transaction(function () use ($dossier, $validated): Dossier {
            $contractType = ContractType::findOrFail($validated['contract_type_id']);
            $dateDebut = $validated['date_debut'] ?? null;
            $dateFinEstimee = $dateDebut
                ? $this->calendar->calculateEndDate($dateDebut, $contractType->jours_payants)->toDateString()
                : null;

            $dossier->update([
                'contract_type_id' => $contractType->id,
                'prix_journalier_fige' => $contractType->prix_journalier_actuel,
                'acompte' => (int) ($validated['acompte'] ?? 0),
                'date_signature' => $validated['date_signature'] ?? null,
                'date_debut' => $dateDebut,
                'date_fin_estimee' => $dateFinEstimee,
            ]);

            return $dossier->fresh(['contractType']);
        });
    }

    /**
     * Compute missing mandatory documents for the given dossier.
     *
     * @return array<string, string>
     */
    public function missingDocuments(Dossier $dossier): array
    {
        $dossier->loadMissing(['motoThermiq', 'activeDocuments']);

        $required = [
            DocumentType::CipClientRecto,
            DocumentType::PhotoClient,
            DocumentType::DroitTaxi,
            DocumentType::CipGarant,
            DocumentType::PhotoGarant,
            DocumentType::CarteGrise,
            DocumentType::PhotoMotoThermiq,
        ];

        $moto = $dossier->motoThermiq;

        if ($moto && $moto->etat_acquisition === 'deuxieme_main') {
            $required[] = DocumentType::ConventionVente;
            $required[] = DocumentType::CipAncienProprietaire;
        }

        $presentTypes = $dossier->activeDocuments
            ->map(fn ($doc): string => $doc->type instanceof DocumentType ? $doc->type->value : (string) $doc->type)
            ->all();

        $missing = [];

        foreach ($required as $type) {
            if (! in_array($type->value, $presentTypes, true)) {
                $missing[$type->value] = $type->label();
            }
        }

        return $missing;
    }

    /**
     * Convert an incomplete dossier to a draft once every mandatory document is available.
     */
    public function syncIncompleteCompletion(Dossier $dossier): Dossier
    {
        if ($dossier->statut !== DossierStatut::Incomplet) {
            return $dossier;
        }

        if ($this->missingDocuments($dossier) !== []) {
            return $dossier;
        }

        $dossier->update([
            'statut' => DossierStatut::Brouillon,
            'visite_agent_id' => null,
        ]);

        activity('dossiers')
            ->causedBy(auth()->user())
            ->performedOn($dossier)
            ->event('incomplete_completed')
            ->withProperties([
                'from' => DossierStatut::Incomplet->value,
                'to' => DossierStatut::Brouillon->value,
            ])
            ->log('Dossier incomplet complété et déplacé parmi les brouillons');

        return $dossier->refresh();
    }

    /**
     * Finalize an Accueil registration as either a visitable draft or a non-visitable incomplete dossier.
     */
    public function finalizeAccueilDraft(
        Dossier $dossier,
        User $actor,
        ?string $avisAccueil = null,
        ?int $visiteAgentId = null
    ): Dossier {
        $missingDocuments = $this->missingDocuments($dossier);

        if ($visiteAgentId !== null && $missingDocuments !== []) {
            throw ValidationException::withMessages([
                'visite_agent_id' => 'Une affectation Visite nécessite que toutes les pièces obligatoires soient jointes.',
            ]);
        }

        $visiteur = $visiteAgentId === null
            ? null
            : User::permission('dossiers.visite.soumettre')
                ->where('is_active', true)
                ->find($visiteAgentId);

        if ($visiteAgentId !== null && $visiteur === null) {
            throw ValidationException::withMessages([
                'visite_agent_id' => 'Veuillez sélectionner un utilisateur actif habilité pour les visites.',
            ]);
        }

        if (! in_array($dossier->statut, [DossierStatut::Brouillon, DossierStatut::Incomplet], true)) {
            throw ValidationException::withMessages([
                'dossier' => 'Seuls les dossiers brouillons ou incomplets peuvent être finalisés depuis l’inscription.',
            ]);
        }

        return DB::transaction(function () use ($dossier, $actor, $avisAccueil, $visiteur): Dossier {
            $this->ensureClientForDossier($dossier);
            $missingDocuments = $this->missingDocuments($dossier);

            $dossier->update([
                'statut' => $missingDocuments === []
                    ? DossierStatut::Brouillon
                    : DossierStatut::Incomplet,
                'agent_id' => $dossier->agent_id ?? $actor->id,
                'visite_agent_id' => $visiteur?->id,
            ]);

            $contenu = trim((string) $avisAccueil);
            if ($contenu !== '') {
                DossierAvis::create([
                    'dossier_id' => $dossier->id,
                    'user_id' => $actor->id,
                    'etape' => DossierEtapeAvis::Accueil,
                    'role_name' => $actor->getRoleNames()->first() ?? 'accueil',
                    'decision' => $visiteur ? 'brouillon_affecte_visite' : 'inscription_incomplete',
                    'contenu' => $contenu,
                ]);
            }

            activity('dossiers')
                ->causedBy($actor)
                ->performedOn($dossier)
                ->event($visiteur ? 'visitor_assigned' : 'incomplete_submitted')
                ->withProperties([
                    'statut' => $dossier->statut->value,
                    'visite_agent_id' => $visiteur?->id,
                    'avis_accueil' => $contenu !== '' ? $contenu : null,
                ])
                ->log($visiteur
                    ? "Dossier brouillon {$dossier->numero} affecté à l'agent Visite {$visiteur->name}"
                    : "Inscription {$dossier->numero} enregistrée comme incomplète sans visite");

            return $dossier->fresh();
        });
    }

    /**
     * @deprecated Utiliser DossierWorkflowService::submitByVisite() pour la soumission réelle.
     */
    public function submit(Dossier $dossier, User $actor, ?string $avisAccueil = null): Dossier
    {
        return $this->finalizeAccueilDraft($dossier, $actor, $avisAccueil);
    }

    private function storeOptionalDocument(
        Dossier $dossier,
        DocumentType $type,
        ?UploadedFile $file,
        User $actor
    ): void {
        if (! $file) {
            return;
        }

        $existing = $dossier->activeDocuments()->where('type', $type->value)->latest('id')->first();

        $this->documentStorage->storeForDossier($dossier, $type, $file, $actor, $existing);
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

    /**
     * Normalize optional text fields to null instead of persisting empty strings.
     */
    private function nullableTrim(?string $value): ?string
    {
        $normalized = trim((string) $value);

        return $normalized !== '' ? $normalized : null;
    }
}
