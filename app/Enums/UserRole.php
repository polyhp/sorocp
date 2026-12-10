<?php

namespace App\Enums;

enum UserRole: string
{
    case Accueil = 'accueil';
    case Visite = 'visite';
    case Validation = 'validation';
    case Retrait = 'retrait';
    case Livraison = 'livraison';
    case Secretariat = 'secretariat';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Accueil => 'Accueil',
            self::Visite => 'Visite',
            self::Validation => 'Validation',
            self::Retrait => 'Retrait',
            self::Livraison => 'Livraison',
            self::Secretariat => 'Secrétariat',
            self::Admin => 'Administrateur',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Accueil => 'Inscription client & moto thermique en brouillon, pièces signées et avis d\'accueil',
            self::Visite => 'Visite à domicile des dossiers en brouillon, rédaction d\'avis et soumission',
            self::Validation => 'Vérification des dossiers soumis + avis, validation (génération contrat) ou refus',
            self::Retrait => 'Contrôle et retrait moto thermique des dossiers validés + bordereau de retrait PDF',
            self::Livraison => 'Stock motos électriques, attribution libre, droit taxi électrique, attestation & livraison',
            self::Secretariat => 'Consultation, téléchargement, impression des documents et exports PDF filtrés',
            self::Admin => 'Accès complet, gestion des rôles/utilisateurs, tarifs, stock et journal d\'audit',
        };
    }

    /**
     * Canonical permissions assigned by default to each role.
     *
     * @return array<int, string>
     */
    public function defaultPermissions(): array
    {
        return match ($this) {
            self::Accueil => [
                'clients.creer',
                'clients.voir',
                'clients.modifier',
                'clients.documents.voir',
                'dossiers.avis.rediger',
                'dossiers.reouvrir',
                'dossiers.visite.assigner',
            ],
            self::Visite => [
                'clients.voir',
                'clients.documents.voir',
                'dossiers.avis.rediger',
                'dossiers.visite.soumettre',
            ],
            self::Validation => [
                'clients.voir',
                'clients.documents.voir',
                'clients.historique.voir',
                'dossiers.avis.rediger',
                'clients.valider',
            ],
            self::Retrait => [
                'clients.voir',
                'clients.documents.voir',
                'dossiers.avis.rediger',
                'dossiers.retrait.effectuer',
            ],
            self::Livraison => [
                'clients.voir',
                'clients.documents.voir',
                'dossiers.avis.rediger',
                'dossiers.livraison.effectuer',
                'dossiers.cloturer',
                'motos_electriques.voir',
            ],
            self::Secretariat => [
                'clients.voir',
                'clients.documents.voir',
                'documents.imprimer',
                'exports.pdf',
                'motos_electriques.voir',
            ],
            self::Admin => [], // Admin bypasses permission checks via Gate::before
        };
    }

    /**
     * @return array<string, string>
     */
    public static function selectOptions(): array
    {
        $options = [];
        foreach (self::cases() as $role) {
            $options[$role->value] = "{$role->label()} — {$role->description()}";
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $role): string => $role->value, self::cases());
    }
}
