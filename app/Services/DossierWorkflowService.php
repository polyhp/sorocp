<?php

namespace App\Services;

use App\Contracts\MessagingNotifierInterface;
use App\Enums\DocumentType;
use App\Enums\DossierEtapeAvis;
use App\Enums\DossierStatut;
use App\Enums\MotoElectriqueStatut;
use App\Jobs\GenerateWorkflowPdfJob;
use App\Models\Dossier;
use App\Models\DossierAvis;
use App\Models\Localisation;
use App\Models\MotoElectrique;
use App\Models\User;
use App\Notifications\DossierRefuseNotification;
use App\Notifications\DossierStatusChangedNotification;
use App\Notifications\RetraitNonConformeNotification;
use App\Support\PlusCode;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Throwable;

class DossierWorkflowService
{
    public function __construct(
        private readonly SecureDocumentStorage $documentStorage,
    ) {}

    /**
     * Transition: BROUILLON -> SOUMIS after an assigned visitor submits a signed visit document.
     *
     * @param  array<string, mixed>  $visiteMeta
     *
     * @throws AuthorizationException|ValidationException
     */
    public function submitByVisite(Dossier $dossier, User $actor, string $avisContenu, array $visiteMeta = []): Dossier
    {
        $this->authorizeAction($actor, ['visite', 'admin'], 'dossiers.visite.soumettre');
        $this->authorizeVisitorAssignment($dossier, $actor);

        $contenu = trim($avisContenu);
        if (mb_strlen($contenu) < 5) {
            throw ValidationException::withMessages([
                'avis' => 'Veuillez rédiger votre avis de visite (au moins 5 caractères) avant de soumettre le dossier.',
            ]);
        }

        $updated = DB::transaction(function () use ($dossier, $actor, $contenu, $visiteMeta): Dossier {
            $syncToken = isset($visiteMeta['sync_token']) && is_string($visiteMeta['sync_token'])
                ? trim($visiteMeta['sync_token'])
                : null;
            $syncToken = $syncToken !== '' ? $syncToken : null;

            if ($syncToken !== null) {
                $existingSync = DossierAvis::query()->where('sync_token', $syncToken)->first();
                if ($existingSync !== null) {
                    if ($existingSync->dossier_id !== $dossier->id) {
                        throw ValidationException::withMessages([
                            'sync_token' => 'Ce jeton de synchronisation correspond à un autre dossier.',
                        ]);
                    }

                    return Dossier::query()->findOrFail($dossier->id);
                }
            }

            $locked = Dossier::query()
                ->with(['client.localisation', 'garant', 'motoThermiq', 'contractType', 'activeDocuments'])
                ->lockForUpdate()
                ->findOrFail($dossier->id);

            if ($locked->statut !== DossierStatut::Brouillon) {
                throw ValidationException::withMessages([
                    'dossier' => 'Seuls les dossiers Brouillon peuvent être soumis après une visite.',
                ]);
            }

            $this->assertVersionMatches($locked, $visiteMeta['expected_version'] ?? null);
            $this->assertTransitionAllowed($locked, DossierStatut::Soumis);

            $sigAgent = $this->sanitizePngDataUri($visiteMeta['signature_agent'] ?? null);
            $sigClient = $this->sanitizePngDataUri($visiteMeta['signature_client'] ?? null);
            $sigGarant = $this->sanitizePngDataUri($visiteMeta['signature_garant'] ?? null);

            $signatureErrors = [];
            if ($sigAgent === null) {
                $signatureErrors['signature_agent'] = 'La signature de l’agent de visite est obligatoire.';
            }
            if ($sigClient === null) {
                $signatureErrors['signature_client'] = 'La signature du client est obligatoire.';
            }
            if ($sigGarant === null) {
                $signatureErrors['signature_garant'] = 'La signature du garant est obligatoire.';
            }
            if ($signatureErrors !== []) {
                throw ValidationException::withMessages($signatureErrors);
            }

            if (isset($visiteMeta['correction_localisation']) && is_array($visiteMeta['correction_localisation'])) {
                $corr = $visiteMeta['correction_localisation'];
                if (isset($corr['latitude'], $corr['longitude']) && $corr['latitude'] !== '' && $corr['longitude'] !== '') {
                    $this->applyClientLocalisationCorrection($locked, $actor, $corr, $corr['motif'] ?? null);
                    $locked->load('client.localisation');
                }
            }

            $gpsLat = isset($visiteMeta['gps_visite_lat']) && $visiteMeta['gps_visite_lat'] !== '' ? (float) $visiteMeta['gps_visite_lat'] : null;
            $gpsLng = isset($visiteMeta['gps_visite_lng']) && $visiteMeta['gps_visite_lng'] !== '' ? (float) $visiteMeta['gps_visite_lng'] : null;
            $gpsPrecision = isset($visiteMeta['gps_visite_precision_metres']) && $visiteMeta['gps_visite_precision_metres'] !== ''
                ? min(50000, max(0, (int) $visiteMeta['gps_visite_precision_metres']))
                : null;
            $gpsCapturedAt = ! empty($visiteMeta['gps_visite_captured_at'])
                ? Carbon::parse((string) $visiteMeta['gps_visite_captured_at'])
                : ($gpsLat !== null && $gpsLng !== null ? now() : null);

            $gpsGarantLat = isset($visiteMeta['gps_garant_lat']) && $visiteMeta['gps_garant_lat'] !== '' ? (float) $visiteMeta['gps_garant_lat'] : null;
            $gpsGarantLng = isset($visiteMeta['gps_garant_lng']) && $visiteMeta['gps_garant_lng'] !== '' ? (float) $visiteMeta['gps_garant_lng'] : null;
            $gpsGarantPrecision = isset($visiteMeta['gps_garant_precision_metres']) && $visiteMeta['gps_garant_precision_metres'] !== ''
                ? min(50000, max(0, (int) $visiteMeta['gps_garant_precision_metres']))
                : null;

            $distanceEcart = null;
            if ($gpsLat !== null && $gpsLng !== null && $locked->client?->localisation) {
                $distanceEcart = $locked->client->localisation->distanceSphereMetersTo($gpsLat, $gpsLng);
            } elseif ($gpsLat !== null && $gpsLng !== null && $locked->client && ! $locked->client->localisation) {
                Localisation::create([
                    'localisable_type' => $locked->client::class,
                    'localisable_id' => $locked->client->id,
                    'latitude' => $gpsLat,
                    'longitude' => $gpsLng,
                    'precision_metres' => $gpsPrecision,
                    'adresse_libre' => $locked->client->adresse,
                    'point_de_repere' => 'Position définie lors de la visite',
                    'source' => 'GPS',
                    'captured_at' => $gpsCapturedAt ?? now(),
                ]);
                $locked->load('client.localisation');
            }

            if ($gpsGarantLat !== null && $gpsGarantLng !== null && $locked->garant) {
                $garantLoc = $locked->garant->localisation;
                $garantPayload = [
                    'latitude' => $gpsGarantLat,
                    'longitude' => $gpsGarantLng,
                    'precision_metres' => $gpsGarantPrecision,
                    'adresse_libre' => $locked->garant->adresse,
                    'point_de_repere' => $garantLoc?->point_de_repere ?: 'Position garant définie lors de la visite',
                    'source' => 'GPS',
                    'captured_at' => now(),
                ];
                if ($garantLoc) {
                    $garantLoc->update($garantPayload);
                } else {
                    Localisation::create(array_merge($garantPayload, [
                        'localisable_type' => $locked->garant::class,
                        'localisable_id' => $locked->garant->id,
                    ]));
                }
            }

            $maxDistanceMeters = max(1, (int) config('soroc.visite.max_distance_meters', 150));
            $commentaireEcart = isset($visiteMeta['commentaire_ecart']) ? trim((string) $visiteMeta['commentaire_ecart']) : '';

            if ($distanceEcart !== null && $distanceEcart > $maxDistanceMeters && mb_strlen($commentaireEcart) < 5) {
                throw ValidationException::withMessages([
                    'commentaire_ecart' => "Écart GPS de {$distanceEcart} m supérieur au seuil autorisé ({$maxDistanceMeters} m) : un commentaire explicatif obligatoire (min. 5 caractères) est requis.",
                ]);
            }

            $photos = $visiteMeta['photos'] ?? [];
            if (is_array($photos)) {
                foreach ($photos as $photo) {
                    if ($photo instanceof UploadedFile) {
                        $this->documentStorage->storeForDossier(
                            $locked,
                            DocumentType::PhotoVisite,
                            $photo,
                            $actor,
                            null,
                            'Photo prise lors de la visite terrain'
                        );
                    }
                }
            }

            $previousStatus = $locked->statut;
            $locked->update([
                'statut' => DossierStatut::Soumis,
                'soumis_at' => now(),
            ]);

            $checklist = is_array($visiteMeta['checklist'] ?? null) ? $visiteMeta['checklist'] : [];
            $checklist['signature_agent'] = $sigAgent;
            $checklist['signature_client'] = $sigClient;
            $checklist['signature_garant'] = $sigGarant;
            if (! empty($visiteMeta['code_unique_map'])) {
                $checklist['code_unique_map_client'] = strtoupper(trim((string) $visiteMeta['code_unique_map']));
            } elseif ($gpsLat !== null && $gpsLng !== null) {
                $checklist['code_unique_map_client'] = PlusCode::encode($gpsLat, $gpsLng);
            }
            if (! empty($visiteMeta['code_unique_map_garant'])) {
                $checklist['code_unique_map_garant'] = strtoupper(trim((string) $visiteMeta['code_unique_map_garant']));
            } elseif ($gpsGarantLat !== null && $gpsGarantLng !== null) {
                $checklist['code_unique_map_garant'] = PlusCode::encode($gpsGarantLat, $gpsGarantLng);
            }

            $this->createAvis($locked, $actor, DossierEtapeAvis::Visite, $contenu, 'soumis_apres_visite', [
                'checklist' => $checklist,
                'note' => isset($visiteMeta['note']) ? (int) $visiteMeta['note'] : null,
                'gps_visite_lat' => $gpsLat,
                'gps_visite_lng' => $gpsLng,
                'gps_visite_precision_metres' => $gpsPrecision,
                'gps_visite_captured_at' => $gpsCapturedAt,
                'distance_ecart_metres' => $distanceEcart,
                'commentaire_ecart' => $commentaireEcart !== '' ? $commentaireEcart : null,
                'sync_token' => $syncToken,
            ]);

            $this->logTransition($locked, $actor, 'visite_submitted', $previousStatus, DossierStatut::Soumis, [
                'avis' => $contenu,
                'distance_ecart_metres' => $distanceEcart,
                'gps_visite_precision_metres' => $gpsPrecision,
                'commentaire_ecart' => $commentaireEcart !== '' ? $commentaireEcart : null,
            ]);

            return $locked->fresh();
        });

        $this->dispatchPdf($updated, DocumentType::DocumentVisiteSigne, $actor);

        return $updated;
    }

    /**
     * Allow Visite (or Admin) to correct client's declared domicile location and audit old/new coordinates.
     *
     * @param  array<string, mixed>  $locationData
     *
     * @throws AuthorizationException|ValidationException
     */
    public function correctClientLocalisationByVisite(
        Dossier $dossier,
        User $actor,
        array $locationData,
        ?string $motif = null
    ): Localisation {
        $this->authorizeAction($actor, ['visite', 'admin'], 'dossiers.visite.soumettre');
        $this->authorizeVisitorAssignment($dossier, $actor);

        return DB::transaction(function () use ($dossier, $actor, $locationData, $motif): Localisation {
            $locked = Dossier::query()->with('client.localisation')->lockForUpdate()->findOrFail($dossier->id);

            return $this->applyClientLocalisationCorrection($locked, $actor, $locationData, $motif);
        });
    }

    /**
     * @param  array<string, mixed>  $locationData
     */
    private function applyClientLocalisationCorrection(
        Dossier $dossier,
        User $actor,
        array $locationData,
        ?string $motif = null
    ): Localisation {
        if (! $dossier->client) {
            throw ValidationException::withMessages([
                'client' => 'Ce dossier ne contient pas encore de fiche client.',
            ]);
        }

        $existing = $dossier->client->localisation;
        $before = $existing ? [
            'latitude' => $existing->latitude,
            'longitude' => $existing->longitude,
            'commune' => $existing->commune,
            'quartier' => $existing->quartier,
            'departement' => $existing->departement,
            'point_de_repere' => $existing->point_de_repere,
        ] : null;

        $payload = [
            'latitude' => (float) $locationData['latitude'],
            'longitude' => (float) $locationData['longitude'],
            'precision_metres' => isset($locationData['precision_metres']) && $locationData['precision_metres'] !== ''
                ? (int) $locationData['precision_metres']
                : $existing?->precision_metres,
            'commune' => $locationData['commune'] ?? $existing?->commune,
            'quartier' => $locationData['quartier'] ?? $existing?->quartier,
            'departement' => $locationData['departement'] ?? $existing?->departement,
            'point_de_repere' => filled($locationData['point_de_repere'] ?? null)
                ? trim((string) $locationData['point_de_repere'])
                : ($existing?->point_de_repere ?? 'Position corrigée lors de la visite'),
            'adresse_libre' => $dossier->client->adresse,
            'source' => in_array($locationData['source'] ?? '', ['GPS', 'CARTE', 'RECHERCHE'], true)
                ? $locationData['source']
                : 'GPS',
            'captured_at' => now(),
        ];

        if ($existing) {
            $existing->update($payload);
            $updated = $existing->fresh();
        } else {
            $updated = Localisation::create(array_merge($payload, [
                'localisable_type' => $dossier->client::class,
                'localisable_id' => $dossier->client->id,
            ]));
        }

        $after = [
            'latitude' => $updated->latitude,
            'longitude' => $updated->longitude,
            'commune' => $updated->commune,
            'quartier' => $updated->quartier,
            'departement' => $updated->departement,
            'point_de_repere' => $updated->point_de_repere,
        ];

        activity('localisation')
            ->causedBy($actor)
            ->performedOn($dossier)
            ->event('localisation_corrected')
            ->withProperties([
                'dossier_id' => $dossier->id,
                'client_id' => $dossier->client->id,
                'ancienne_valeur' => $before,
                'nouvelle_valeur' => $after,
                'motif' => filled($motif) ? trim((string) $motif) : null,
            ])
            ->log("Correction de la localisation client lors de la visite ({$dossier->numero})");

        return $updated;
    }

    /**
     * Transition: SOUMIS -> VALIDE (Rôle Validation).
     *
     * @throws AuthorizationException|ValidationException
     */
    public function validateByValidation(Dossier $dossier, User $actor, ?string $avisContenu = null, ?int $expectedVersion = null): Dossier
    {
        $this->authorizeAction($actor, ['validation', 'admin'], 'clients.valider');

        $updated = DB::transaction(function () use ($dossier, $actor, $avisContenu, $expectedVersion): Dossier {
            $locked = Dossier::query()->lockForUpdate()->findOrFail($dossier->id);
            $this->assertVersionMatches($locked, $expectedVersion);
            $this->assertTransitionAllowed($locked, DossierStatut::Valide);

            $locked->update([
                'statut' => DossierStatut::Valide,
                'motif_refus' => null,
                'valide_at' => now(),
                'valide_par' => $actor->id,
            ]);

            $contenu = trim((string) $avisContenu);
            if ($contenu !== '') {
                $this->createAvis($locked, $actor, DossierEtapeAvis::Validation, $contenu, 'valide');
            }

            $this->logTransition($locked, $actor, 'validated', DossierStatut::Soumis, DossierStatut::Valide);

            return $locked->fresh();
        });

        return $updated;
    }

    /**
     * Transition: SOUMIS -> REFUSE (Rôle Validation, motif obligatoire + notification à l'Accueil).
     *
     * @throws AuthorizationException|ValidationException
     */
    public function refuseByValidation(Dossier $dossier, User $actor, string $motifRefus, ?string $avisContenu = null): Dossier
    {
        $this->authorizeAction($actor, ['validation', 'admin'], 'clients.valider');
        $this->assertTransitionAllowed($dossier, DossierStatut::Refuse);

        $motif = trim($motifRefus);
        if (mb_strlen($motif) < 5) {
            throw ValidationException::withMessages([
                'motif_refus' => 'Le motif du refus doit contenir au moins 5 caractères.',
            ]);
        }

        $refused = DB::transaction(function () use ($dossier, $actor, $motif, $avisContenu): Dossier {
            $locked = Dossier::query()->with(['client', 'agent'])->lockForUpdate()->findOrFail($dossier->id);
            $this->assertTransitionAllowed($locked, DossierStatut::Refuse);

            $locked->update([
                'statut' => DossierStatut::Refuse,
                'motif_refus' => $motif,
                'valide_at' => now(),
                'valide_par' => $actor->id,
            ]);

            $reviewText = trim((string) $avisContenu) !== '' ? trim((string) $avisContenu) : $motif;
            $this->createAvis($locked, $actor, DossierEtapeAvis::Validation, $reviewText, 'refuse');

            $accueilRecipients = User::role('accueil')
                ->where('is_active', true)
                ->get();

            if ($locked->agent && $locked->agent->is_active) {
                $accueilRecipients->push($locked->agent);
            }

            $recipients = $accueilRecipients->unique('id')->values();
            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new DossierRefuseNotification($locked, $actor, $motif));
            }

            $this->logTransition($locked, $actor, 'refused', DossierStatut::Soumis, DossierStatut::Refuse, [
                'motif_refus' => $motif,
                'notified_accueil_user_ids' => $recipients->pluck('id')->all(),
            ]);

            return $locked->fresh();
        });

        return $refused;
    }

    /**
     * Transition: REFUSE -> BROUILLON (Rôle Accueil pour correction).
     *
     * @throws AuthorizationException|ValidationException
     */
    public function reopenToBrouillon(Dossier $dossier, User $actor, ?string $avisContenu = null): Dossier
    {
        $this->authorizeAction($actor, ['accueil', 'admin'], 'dossiers.reouvrir');
        $this->assertTransitionAllowed($dossier, DossierStatut::Brouillon);

        return DB::transaction(function () use ($dossier, $actor, $avisContenu): Dossier {
            $dossier->update([
                'statut' => DossierStatut::Brouillon,
                'motif_refus' => null,
            ]);

            $contenu = trim((string) $avisContenu);
            if ($contenu !== '') {
                $this->createAvis($dossier, $actor, DossierEtapeAvis::Accueil, $contenu, 'reouvert_en_brouillon');
            }

            $this->logTransition($dossier, $actor, 'reopened', DossierStatut::Refuse, DossierStatut::Brouillon);

            return $dossier->fresh();
        });
    }

    /**
     * Transition: VALIDE -> RETRAIT_FAIT (Rôle Retrait) + génération automatique du bordereau de retrait PDF.
     *
     * @param  array<string, mixed>  $meta
     *
     * @throws AuthorizationException|ValidationException
     */
    public function recordRetraitThermiq(Dossier $dossier, User $actor, ?string $avisContenu = null, array $meta = []): Dossier
    {
        $this->authorizeAction($actor, ['retrait', 'admin'], 'dossiers.retrait.effectuer');
        $this->assertTransitionAllowed($dossier, DossierStatut::RetraitFait);

        $updated = DB::transaction(function () use ($dossier, $actor, $avisContenu, $meta): Dossier {
            $locked = Dossier::query()->lockForUpdate()->findOrFail($dossier->id);
            $this->assertTransitionAllowed($locked, DossierStatut::RetraitFait);

            $photos = $meta['photos'] ?? [];
            if (is_array($photos)) {
                foreach ($photos as $photo) {
                    if ($photo instanceof UploadedFile) {
                        $this->documentStorage->storeForDossier(
                            $locked,
                            DocumentType::PhotoRetrait,
                            $photo,
                            $actor,
                            null,
                            'Photo état moto Thermiq au retrait'
                        );
                    }
                }
            }

            $locked->update([
                'statut' => DossierStatut::RetraitFait,
                'retrait_at' => now(),
                'retrait_par' => $actor->id,
            ]);

            $checklist = is_array($meta['checklist'] ?? null) ? $meta['checklist'] : [];
            $signatureClient = $this->sanitizePngDataUri($meta['signature_client'] ?? null);
            $signatureAgent = $this->sanitizePngDataUri($meta['signature_agent'] ?? null);
            if ($signatureClient !== null) {
                $checklist['signature_client'] = $signatureClient;
            }
            if ($signatureAgent !== null) {
                $checklist['signature_agent'] = $signatureAgent;
            }

            $contenu = trim((string) $avisContenu);
            if ($contenu !== '' || $checklist !== []) {
                $this->createAvis(
                    $locked,
                    $actor,
                    DossierEtapeAvis::Retrait,
                    $contenu !== '' ? $contenu : 'Moto Thermiq contrôlée conforme et retirée.',
                    'retrait_conforme',
                    ['checklist' => $checklist !== [] ? $checklist : null]
                );
            }

            $this->logTransition($locked, $actor, 'retrait_completed', DossierStatut::Valide, DossierStatut::RetraitFait, [
                'checklist_count' => count($checklist),
                'has_signature' => $signatureClient !== null || $signatureAgent !== null,
            ]);

            return $locked->fresh();
        });

        $this->dispatchPdf($updated, DocumentType::BordereauRetrait, $actor);

        return $updated;
    }

    /**
     * Report non-conformity during Thermiq retrieval without transitioning, notifying Validation users.
     *
     * @param  array<int, UploadedFile|mixed>  $photos
     *
     * @throws AuthorizationException|ValidationException
     */
    public function reportRetraitNonConforme(Dossier $dossier, User $actor, string $motif, array $photos = []): Dossier
    {
        $this->authorizeAction($actor, ['retrait', 'admin'], 'dossiers.retrait.effectuer');

        if ($dossier->statut !== DossierStatut::Valide) {
            throw ValidationException::withMessages([
                'statut' => 'Le signalement de non-conformité au retrait ne s\'applique qu\'aux dossiers au statut Validé.',
            ]);
        }

        $cleanMotif = trim($motif);
        if (mb_strlen($cleanMotif) < 5) {
            throw ValidationException::withMessages([
                'motif' => 'Veuillez décrire la non-conformité constatée (au moins 5 caractères).',
            ]);
        }

        return DB::transaction(function () use ($dossier, $actor, $cleanMotif, $photos): Dossier {
            $locked = Dossier::query()->with(['client', 'validateur'])->lockForUpdate()->findOrFail($dossier->id);

            foreach ($photos as $photo) {
                if ($photo instanceof UploadedFile) {
                    $this->documentStorage->storeForDossier(
                        $locked,
                        DocumentType::PhotoRetrait,
                        $photo,
                        $actor,
                        null,
                        'Photo non-conformité constatée au retrait'
                    );
                }
            }

            $this->createAvis($locked, $actor, DossierEtapeAvis::Retrait, $cleanMotif, 'non_conforme');

            $validationRecipients = User::role('validation')
                ->where('is_active', true)
                ->get();

            if ($locked->validateur && $locked->validateur->is_active) {
                $validationRecipients->push($locked->validateur);
            }

            $recipients = $validationRecipients->unique('id')->values();
            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new RetraitNonConformeNotification($locked, $actor, $cleanMotif));
            }

            activity('workflow')
                ->causedBy($actor)
                ->performedOn($locked)
                ->event('retrait_non_conforme')
                ->withProperties([
                    'motif' => $cleanMotif,
                    'notified_validation_user_ids' => $recipients->pluck('id')->all(),
                ])
                ->log("Non-conformité signalée au retrait sur le dossier {$locked->numero}");

            return $locked->fresh();
        });

        $this->dispatchPdf($updated, DocumentType::DocumentVisiteSigne, $actor);

        return $updated;
    }

    /**
     * Atomically reserve a free electric motorcycle for a dossier inside a DB lock.
     *
     * @throws AuthorizationException|ValidationException
     */
    public function reserveMotoElectriqueForDossier(Dossier $dossier, User $actor, int $motoElectriqueId): MotoElectrique
    {
        $this->authorizeAction($actor, ['livraison', 'admin'], 'dossiers.livraison.effectuer');

        return DB::transaction(function () use ($dossier, $actor, $motoElectriqueId): MotoElectrique {
            $moto = MotoElectrique::query()->lockForUpdate()->find($motoElectriqueId);

            if (! $moto || ($moto->statut !== MotoElectriqueStatut::Disponible && ! ($moto->statut === MotoElectriqueStatut::Reservee && $moto->dossier_id === $dossier->id))) {
                throw ValidationException::withMessages([
                    'moto_electrique_id' => 'Cette moto électrique est déjà réservée ou attribuée.',
                ]);
            }

            $moto->update([
                'statut' => MotoElectriqueStatut::Reservee,
                'dossier_id' => $dossier->id,
            ]);

            activity('stock')
                ->causedBy($actor)
                ->performedOn($moto)
                ->event('moto_reserved')
                ->withProperties([
                    'dossier_id' => $dossier->id,
                    'dossier_numero' => $dossier->numero,
                    'numero_chassis' => $moto->numero_chassis,
                ])
                ->log("Réservation moto électrique {$moto->numero_chassis} pour {$dossier->numero}");

            return $moto->fresh();
        });
    }

    /**
     * Transition: RETRAIT_FAIT -> LIVRE (Rôle Livraison) :
     * - verrouille la moto électrique libre (statut RESERVEE puis LIVREE/Attribuee),
     * - enregistre les vérifications documentaires et la photo du droit taxi électrique,
     * - génère l'attestation de mise à disposition PDF et le bordereau de livraison PDF.
     *
     * @param  array<string, mixed>  $meta
     *
     * @throws AuthorizationException|ValidationException
     */
    public function recordLivraisonElectrique(
        Dossier $dossier,
        User $actor,
        int $motoElectriqueId,
        UploadedFile $droitTaxiElectrique,
        ?string $avisContenu = null,
        array $meta = []
    ): Dossier {
        $this->authorizeAction($actor, ['livraison', 'admin'], 'dossiers.livraison.effectuer');
        $this->assertTransitionAllowed($dossier, DossierStatut::Livre);

        $updated = DB::transaction(function () use ($dossier, $actor, $motoElectriqueId, $droitTaxiElectrique, $avisContenu, $meta): Dossier {
            $moto = MotoElectrique::query()->lockForUpdate()->find($motoElectriqueId);

            $isSelectable = $moto && (
                $moto->statut === MotoElectriqueStatut::Disponible
                || ($moto->statut === MotoElectriqueStatut::Reservee && $moto->dossier_id === $dossier->id)
            );

            if (! $isSelectable) {
                throw ValidationException::withMessages([
                    'moto_electrique_id' => 'La moto électrique sélectionnée n\'est plus disponible dans le stock.',
                ]);
            }

            // Passe d'abord au statut RESERVEE sous verrou avant finalisation des pièces
            if ($moto->statut !== MotoElectriqueStatut::Reservee) {
                $moto->update([
                    'statut' => MotoElectriqueStatut::Reservee,
                    'dossier_id' => $dossier->id,
                ]);
            }

            $existingDroit = $dossier->activeDocuments()
                ->where('type', DocumentType::DroitTaxiElectrique->value)
                ->latest('id')
                ->first();

            $this->documentStorage->storeForDossier(
                dossier: $dossier,
                type: DocumentType::DroitTaxiElectrique,
                file: $droitTaxiElectrique,
                actor: $actor,
                replace: $existingDroit,
                commentaire: 'Droit taxi de la moto électrique livrée'
            );

            $verifiedDocuments = is_array($meta['verified_documents'] ?? null) ? $meta['verified_documents'] : [];
            if ($verifiedDocuments !== []) {
                $dossier->activeDocuments()
                    ->whereIn('id', array_map('intval', $verifiedDocuments))
                    ->update([
                        'est_conforme' => true,
                        'verifie_par' => $actor->id,
                        'verifie_at' => now(),
                    ]);
            }

            $moto->update([
                'statut' => MotoElectriqueStatut::Attribuee,
                'dossier_id' => $dossier->id,
                'attribuee_at' => now(),
            ]);

            $dossier->update([
                'statut' => DossierStatut::Livre,
                'moto_electrique_id' => $moto->id,
                'livre_at' => now(),
                'livre_par' => $actor->id,
            ]);

            $checklist = [
                'verified_document_ids' => array_map('intval', $verifiedDocuments),
            ];
            $signatureClient = $this->sanitizePngDataUri($meta['signature_client'] ?? null);
            $signatureAgent = $this->sanitizePngDataUri($meta['signature_agent'] ?? null);
            if ($signatureClient !== null) {
                $checklist['signature_client'] = $signatureClient;
            }
            if ($signatureAgent !== null) {
                $checklist['signature_agent'] = $signatureAgent;
            }

            $contenu = trim((string) $avisContenu);
            if ($contenu !== '' || $verifiedDocuments !== [] || $signatureClient !== null || $signatureAgent !== null) {
                $this->createAvis(
                    $dossier,
                    $actor,
                    DossierEtapeAvis::Livraison,
                    $contenu !== '' ? $contenu : 'Documents contrôlés et moto électrique livrée.',
                    'moto_electrique_livree',
                    ['checklist' => $checklist]
                );
            }

            $this->logTransition($dossier, $actor, 'delivered', DossierStatut::RetraitFait, DossierStatut::Livre, [
                'moto_electrique_id' => $moto->id,
                'numero_chassis_electrique' => $moto->numero_chassis,
                'verified_document_ids' => array_map('intval', $verifiedDocuments),
                'has_signature' => $signatureClient !== null || $signatureAgent !== null,
            ]);

            return $dossier->fresh(['motoElectrique']);
        });

        $this->dispatchPdf($updated, DocumentType::AttestationMiseDisposition, $actor);
        $this->dispatchPdf($updated, DocumentType::BordereauLivraison, $actor);

        return $updated;
    }

    /**
     * Transition: LIVRE -> CLOTURE (Rôle Livraison ou Admin).
     *
     * @throws AuthorizationException|ValidationException
     */
    public function cloturer(Dossier $dossier, User $actor, ?string $avisContenu = null): Dossier
    {
        $this->authorizeAction($actor, ['livraison', 'admin'], 'dossiers.cloturer');
        $this->assertTransitionAllowed($dossier, DossierStatut::Cloture);

        return DB::transaction(function () use ($dossier, $actor, $avisContenu): Dossier {
            $dossier->update([
                'statut' => DossierStatut::Cloture,
                'cloture_at' => now(),
                'cloture_par' => $actor->id,
            ]);

            $contenu = trim((string) $avisContenu);
            if ($contenu !== '') {
                $this->createAvis($dossier, $actor, DossierEtapeAvis::Livraison, $contenu, 'dossier_cloture');
            }

            $this->logTransition($dossier, $actor, 'closed', DossierStatut::Livre, DossierStatut::Cloture);

            return $dossier->fresh();
        });
    }

    /**
     * Record a timestamped step review on a dossier by an authorized role.
     *
     * @throws AuthorizationException|ValidationException
     */
    public function addAvis(
        Dossier $dossier,
        User $actor,
        DossierEtapeAvis $etape,
        string $contenu,
        ?string $decision = null
    ): DossierAvis {
        if (! $actor->hasRole('admin') && ! $actor->can('dossiers.avis.rediger')) {
            throw new AuthorizationException('Vous n\'êtes pas autorisé à rédiger un avis.');
        }

        $clean = trim($contenu);
        if (mb_strlen($clean) < 3) {
            throw ValidationException::withMessages([
                'contenu' => 'L\'avis doit contenir au moins 3 caractères.',
            ]);
        }

        return $this->createAvis($dossier, $actor, $etape, $clean, $decision);
    }

    /**
     * Authorize an action when actor is active Admin or holds the required granular permission.
     *
     * @param  array<int, string>  $allowedRoles
     *
     * @throws AuthorizationException
     */
    private function authorizeAction(User $actor, array $allowedRoles, string $permission): void
    {
        if ($actor->hasRole('admin') && ($actor->is_active ?? false)) {
            return;
        }

        if (! $actor->can($permission)) {
            throw new AuthorizationException("Action non autorisée : permission manquante ({$permission}).");
        }
    }

    /**
     * Ensure a visitor can only mutate a dossier assigned to them.
     *
     * @throws AuthorizationException
     */
    private function authorizeVisitorAssignment(Dossier $dossier, User $actor): void
    {
        if (! $actor->hasRole('admin') && $dossier->visite_agent_id !== $actor->id) {
            throw new AuthorizationException('Ce dossier n\'est pas affecté à cet agent Visite.');
        }
    }

    /**
     * @throws ValidationException
     */
    private function assertVersionMatches(Dossier $locked, ?int $expectedVersion): void
    {
        if ($expectedVersion !== null && (int) $locked->version !== $expectedVersion) {
            throw ValidationException::withMessages([
                'version' => 'Ce dossier vient d\'être modifié par un autre agent. Rechargez la page avant de réessayer.',
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function assertTransitionAllowed(Dossier $dossier, DossierStatut $target): void
    {
        $current = $dossier->statut;

        if (! $current->canTransitionTo($target)) {
            throw ValidationException::withMessages([
                'statut' => "Transition interdite : impossible de passer de « {$current->shortLabel()} » à « {$target->shortLabel()} ».",
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createAvis(
        Dossier $dossier,
        User $actor,
        DossierEtapeAvis $etape,
        string $contenu,
        ?string $decision = null,
        array $attributes = []
    ): DossierAvis {
        return DossierAvis::create(array_merge([
            'dossier_id' => $dossier->id,
            'user_id' => $actor->id,
            'etape' => $etape,
            'role_name' => $actor->getRoleNames()->first() ?? $etape->value,
            'decision' => $decision,
            'contenu' => $contenu,
        ], array_filter($attributes, fn ($v) => $v !== null)));
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function logTransition(
        Dossier $dossier,
        User $actor,
        string $event,
        DossierStatut $from,
        DossierStatut $to,
        array $extra = []
    ): void {
        activity('workflow')
            ->causedBy($actor)
            ->performedOn($dossier)
            ->event($event)
            ->withProperties(array_merge([
                'statut_avant' => $from->value,
                'statut_apres' => $to->value,
            ], $extra))
            ->log("Transition dossier {$dossier->numero} : {$from->shortLabel()} → {$to->shortLabel()}");

        $targetRole = match ($to) {
            DossierStatut::Brouillon => 'visite',
            DossierStatut::Soumis => 'validation',
            DossierStatut::Valide => 'retrait',
            DossierStatut::RetraitFait => 'livraison',
            DossierStatut::Livre, DossierStatut::Refuse => 'accueil',
            default => null,
        };

        $recipients = collect();
        if ($targetRole !== null) {
            $recipients = User::role($targetRole)->where('is_active', true)->get();
        }
        if ($dossier->agent_id) {
            $agent = User::query()->whereKey($dossier->agent_id)->where('is_active', true)->first();
            if ($agent) {
                $recipients->push($agent);
            }
        }

        $recipients = $recipients
            ->unique('id')
            ->reject(fn (User $u): bool => $u->id === $actor->id)
            ->values();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new DossierStatusChangedNotification($dossier, $from, $to, $actor));
        }

        $clientPhone = $dossier->relationLoaded('client')
            ? $dossier->client?->telephone
            : $dossier->client()->value('telephone');

        if (is_string($clientPhone) && trim($clientPhone) !== '') {
            app(MessagingNotifierInterface::class)->sendMessage(
                $clientPhone,
                "SOROC-P : Dossier {$dossier->numero} passé au statut {$to->shortLabel()}.",
                ['dossier_id' => $dossier->id, 'statut' => $to->value]
            );
        }
    }

    private function dispatchPdf(Dossier $dossier, DocumentType $documentType, User $actor): bool
    {
        $immediateTypes = [
            DocumentType::DocumentVisiteSigne,
            DocumentType::BordereauRetrait,
            DocumentType::AttestationMiseDisposition,
            DocumentType::BordereauLivraison,
        ];

        if (! in_array($documentType, $immediateTypes, true)
            && config('soroc.pdf.async', false)
            && config('queue.default') !== 'sync') {
            GenerateWorkflowPdfJob::dispatch($dossier->id, $documentType->value, $actor->id);

            return true;
        }

        try {
            GenerateWorkflowPdfJob::dispatchSync($dossier->id, $documentType->value, $actor->id);

            return true;
        } catch (Throwable $exception) {
            Log::error('Échec de la génération immédiate du PDF workflow.', [
                'dossier_id' => $dossier->id,
                'dossier_numero' => $dossier->numero,
                'document_type' => $documentType->value,
                'actor_id' => $actor->id,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            if (config('queue.default') !== 'sync') {
                GenerateWorkflowPdfJob::dispatch($dossier->id, $documentType->value, $actor->id);
            }

            return false;
        }
    }

    private function sanitizePngDataUri(mixed $raw): ?string
    {
        if (! is_string($raw)) {
            return null;
        }

        $trimmed = trim($raw);
        if (! str_starts_with($trimmed, 'data:image/png;base64,') || strlen($trimmed) > 250000) {
            return null;
        }

        return $trimmed;
    }
}
