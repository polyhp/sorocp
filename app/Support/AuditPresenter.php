<?php

namespace App\Support;

use App\Enums\DocumentType;
use App\Enums\DossierStatut;
use App\Models\Client;
use App\Models\ContractType;
use App\Models\ContractTypePriceHistory;
use App\Models\Document;
use App\Models\Dossier;
use App\Models\Garant;
use App\Models\MotoThermiq;
use App\Models\User;
use Carbon\CarbonImmutable;
use Spatie\Activitylog\Models\Activity;

class AuditPresenter
{
    /**
     * Technical/internal fields hidden from human-readable change summaries.
     *
     * @var array<int, string>
     */
    private const IGNORED_FIELDS = [
        'id',
        'client_id',
        'garant_id',
        'moto_thermiq_id',
        'chemin_prive',
        'nom_original',
        'remplace_document_id',
        'cip_hash',
        'archived_at',
        'created_at',
        'updated_at',
        'deleted_at',
        'remember_token',
        'email_verified_at',
    ];

    /**
     * Human-readable French labels for tracked attributes.
     *
     * @var array<string, string>
     */
    private const FIELD_LABELS = [
        'numero' => 'Numéro de dossier',
        'nom' => 'Nom',
        'prenom' => 'Prénoms',
        'name' => 'Nom complet',
        'email' => 'Adresse e-mail',
        'date_naissance' => 'Date de naissance',
        'telephone' => 'Téléphone',
        'adresse' => 'Adresse',
        'cip' => 'Numéro CIP',
        'numero_droit_taxi' => 'Numéro du droit taxi',
        'lien_avec_client' => 'Lien avec le client',
        'modele' => 'Modèle de la moto',
        'immatriculation' => 'Immatriculation',
        'etat_acquisition' => 'État d\'acquisition',
        'carte_grise_ancien_proprietaire' => 'Carte grise au nom de l\'ancien propriétaire',
        'nom_ancien_proprietaire' => 'Ancien propriétaire',
        'contract_type_id' => 'Formule de contrat',
        'prix_journalier_fige' => 'Prix journalier retenu',
        'prix_journalier_actuel' => 'Prix journalier',
        'prix_journalier' => 'Prix journalier',
        'acompte' => 'Acompte initial',
        'date_signature' => 'Date de signature',
        'date_debut' => 'Date de début',
        'date_fin_estimee' => 'Date de fin estimée',
        'date_effet' => 'Date d\'effet',
        'statut' => 'Statut du dossier',
        'soumis_at' => 'Date de soumission',
        'valide_at' => 'Date de décision',
        'valide_par' => 'Décidé par',
        'agent_id' => 'Agent en charge',
        'motif_refus' => 'Motif du refus',
        'motif_archivage' => 'Motif de l\'archivage',
        'archive_par' => 'Archivé par',
        'type' => 'Type de pièce',
        'format' => 'Format',
        'taille_octets' => 'Taille du fichier',
        'est_conforme' => 'Conformité',
        'commentaire' => 'Commentaire',
        'est_archive' => 'Statut d\'archivage',
        'verifie_par' => 'Vérifié par',
        'verifie_at' => 'Date de vérification',
        'is_active' => 'Compte actif',
        'must_change_password' => 'Changement de mot de passe obligatoire',
        'password' => 'Mot de passe',
        'possede_moto_thermiq' => 'Possède une moto Thermiq',
        'a_droit_taxi' => 'Titulaire du droit taxi',
    ];

    /**
     * Format a single Activity entry into plain, non-technical French for UI rendering.
     *
     * @param  array<int, string>  $userNames
     * @param  array<int, string>  $contractTypeNames
     * @return array{
     *     badgeLabel: string,
     *     badgeVariant: string,
     *     headline: string,
     *     changes: array<int, array{label: string, before: ?string, after: ?string}>,
     *     humanOld: array<string, string>,
     *     humanNew: array<string, string>
     * }
     */
    public static function present(Activity $activity, array $userNames = [], array $contractTypeNames = []): array
    {
        $props = $activity->properties?->toArray() ?? [];
        $oldRaw = is_array($props['old'] ?? null) ? $props['old'] : [];
        $newRaw = is_array($props['attributes'] ?? null) ? $props['attributes'] : [];
        $event = (string) ($activity->event ?? '');

        [$badgeLabel, $badgeVariant] = self::badgeForEvent($activity, $newRaw);
        $headline = self::buildHeadline($activity, $props, $oldRaw, $newRaw);

        $changes = [];
        $humanOld = [];
        $humanNew = [];

        $keys = array_unique(array_merge(array_keys($oldRaw), array_keys($newRaw)));

        foreach ($keys as $field) {
            if (in_array($field, self::IGNORED_FIELDS, true)) {
                continue;
            }

            $label = self::FIELD_LABELS[$field] ?? ucfirst(str_replace('_', ' ', (string) $field));
            $hasOld = array_key_exists($field, $oldRaw);
            $hasNew = array_key_exists($field, $newRaw);

            $beforeFormatted = $hasOld ? self::formatValue((string) $field, $oldRaw[$field], $userNames, $contractTypeNames) : null;
            $afterFormatted = $hasNew ? self::formatValue((string) $field, $newRaw[$field], $userNames, $contractTypeNames) : null;

            if ($beforeFormatted === null && $afterFormatted === null) {
                continue;
            }

            if ($event === 'updated' && $beforeFormatted === $afterFormatted) {
                continue;
            }

            if ($hasOld && $beforeFormatted !== null) {
                $humanOld[$label] = $beforeFormatted;
            }

            if ($hasNew && $afterFormatted !== null) {
                $humanNew[$label] = $afterFormatted;
            }

            $changes[] = [
                'label' => $label,
                'before' => $beforeFormatted,
                'after' => $afterFormatted,
            ];
        }

        return [
            'badgeLabel' => $badgeLabel,
            'badgeVariant' => $badgeVariant,
            'headline' => $headline,
            'changes' => $changes,
            'humanOld' => $humanOld,
            'humanNew' => $humanNew,
        ];
    }

    /**
     * @param  array<string, mixed>  $newRaw
     * @return array{0: string, 1: string}
     */
    private static function badgeForEvent(Activity $activity, array $newRaw): array
    {
        $event = (string) ($activity->event ?? '');

        if ($activity->subject_type === Dossier::class && $event === 'updated' && ! empty($newRaw['motif_archivage'])) {
            return ['Archivage', 'destructive'];
        }

        if ($activity->subject_type === Document::class && $event === 'updated' && ($newRaw['est_archive'] ?? false) === true) {
            return ['Remplacement', 'info'];
        }

        return match ($event) {
            'created' => ['Création', 'soft'],
            'updated' => ['Modification', 'warning'],
            'deleted' => ['Archivage', 'destructive'],
            'restored' => ['Restauration', 'info'],
            'viewed' => ['Consultation', 'info'],
            'login' => ['Connexion', 'soft'],
            'login_failed' => ['Échec de connexion', 'destructive'],
            'logout' => ['Déconnexion', 'info'],
            'permissions_updated' => ['Droits modifiés', 'warning'],
            'access_denied' => ['Accès refusé', 'destructive'],
            default => ['Action', 'info'],
        };
    }

    /**
     * @param  array<string, mixed>  $props
     * @param  array<string, mixed>  $oldRaw
     * @param  array<string, mixed>  $newRaw
     */
    private static function buildHeadline(Activity $activity, array $props, array $oldRaw, array $newRaw): string
    {
        $event = (string) ($activity->event ?? '');
        $subjectType = (string) ($activity->subject_type ?? '');

        if ($subjectType === Dossier::class) {
            if ($event === 'created') {
                return 'Ouverture du dossier client';
            }
            if ($event === 'deleted') {
                return 'Dossier archivé';
            }
            if ($event === 'updated') {
                if (! empty($newRaw['motif_archivage'])) {
                    return 'Dossier archivé avec motif';
                }
                if (isset($newRaw['statut'])) {
                    $statusLabel = DossierStatut::tryFrom((string) $newRaw['statut'])?->label() ?? (string) $newRaw['statut'];

                    return "Statut du dossier passé à « {$statusLabel} »";
                }
                if (array_key_exists('contract_type_id', $newRaw) || array_key_exists('date_debut', $newRaw) || array_key_exists('acompte', $newRaw)) {
                    return 'Paramètres du contrat mis à jour';
                }

                return 'Informations du dossier mises à jour';
            }
        }

        if ($subjectType === Client::class) {
            return match ($event) {
                'created' => 'Profil du client enregistré',
                'updated' => 'Informations du client modifiées',
                'deleted' => 'Fiche client archivée',
                default => $activity->description,
            };
        }

        if ($subjectType === Garant::class) {
            return match ($event) {
                'created' => 'Garant enregistré sur le dossier',
                'updated' => 'Informations du garant modifiées',
                'deleted' => 'Garant retiré',
                default => $activity->description,
            };
        }

        if ($subjectType === MotoThermiq::class) {
            return match ($event) {
                'created' => 'Moto Thermiq enregistrée',
                'updated' => 'Informations de la moto Thermiq modifiées',
                default => $activity->description,
            };
        }

        if ($subjectType === Document::class) {
            $docType = (string) ($newRaw['type'] ?? $oldRaw['type'] ?? $props['type'] ?? '');
            $docLabel = DocumentType::tryFrom($docType)?->label() ?? ($activity->subject?->type?->label() ?? 'Document');

            if ($event === 'created') {
                return "Pièce ajoutée : {$docLabel}";
            }
            if ($event === 'viewed') {
                return "Document consulté : {$docLabel}";
            }
            if ($event === 'updated') {
                if (($newRaw['est_archive'] ?? false) === true) {
                    return "Ancienne version archivée lors du remplacement : {$docLabel}";
                }
                if (array_key_exists('est_conforme', $newRaw)) {
                    $state = $newRaw['est_conforme'] ? 'conforme' : 'non conforme';

                    return "Contrôle de conformité : « {$docLabel} » marqué {$state}";
                }

                return "Pièce mise à jour : {$docLabel}";
            }
        }

        if ($subjectType === ContractType::class || $subjectType === ContractTypePriceHistory::class) {
            return match ($event) {
                'created' => 'Nouveau tarif ou type de contrat enregistré',
                'updated' => 'Tarif du type de contrat modifié',
                default => $activity->description,
            };
        }

        if ($subjectType === User::class) {
            return match ($event) {
                'created' => 'Nouveau compte utilisateur créé',
                'updated' => 'Compte utilisateur modifié',
                'permissions_updated' => 'Droits d\'accès de l\'utilisateur mis à jour',
                default => $activity->description,
            };
        }

        return (string) $activity->description;
    }

    /**
     * @param  array<int, string>  $userNames
     * @param  array<int, string>  $contractTypeNames
     */
    private static function formatValue(string $field, mixed $value, array $userNames, array $contractTypeNames): ?string
    {
        if ($value === null || $value === '') {
            return 'Non renseigné';
        }

        if (is_bool($value)) {
            if ($field === 'est_conforme') {
                return $value ? 'Conforme' : 'Non conforme';
            }

            return $value ? 'Oui' : 'Non';
        }

        if (in_array($field, ['agent_id', 'valide_par', 'archive_par', 'verifie_par'], true)) {
            $id = (int) $value;

            return $userNames[$id] ?? "Agent #{$id}";
        }

        if ($field === 'contract_type_id') {
            $id = (int) $value;

            return $contractTypeNames[$id] ?? "Formule #{$id}";
        }

        if ($field === 'statut') {
            return DossierStatut::tryFrom((string) $value)?->label() ?? (string) $value;
        }

        if ($field === 'type') {
            return DocumentType::tryFrom((string) $value)?->label() ?? (string) $value;
        }

        if ($field === 'etat_acquisition') {
            return match ((string) $value) {
                'premiere_main' => 'Première main',
                'deuxieme_main' => 'Deuxième main',
                default => (string) $value,
            };
        }

        if ($field === 'est_conforme') {
            return ((bool) $value) ? 'Conforme' : 'Non conforme';
        }

        if ($field === 'taille_octets') {
            return number_format((int) ceil(((int) $value) / 1024), 0, ',', ' ').' Ko';
        }

        if (in_array($field, ['prix_journalier_fige', 'prix_journalier_actuel', 'prix_journalier', 'acompte'], true)) {
            return number_format((int) $value, 0, ',', ' ').' FCFA';
        }

        if (in_array($field, ['date_naissance', 'date_signature', 'date_debut', 'date_fin_estimee', 'date_effet'], true)) {
            try {
                return CarbonImmutable::parse((string) $value)->format('d/m/Y');
            } catch (\Throwable) {
                return (string) $value;
            }
        }

        if (in_array($field, ['soumis_at', 'valide_at', 'verifie_at'], true)) {
            try {
                return CarbonImmutable::parse((string) $value)->format('d/m/Y à H:i');
            } catch (\Throwable) {
                return (string) $value;
            }
        }

        if ($field === 'format') {
            return strtoupper((string) $value);
        }

        if (is_array($value)) {
            return implode(', ', array_map(fn ($item): string => is_scalar($item) ? (string) $item : '', $value));
        }

        return (string) $value;
    }
}
