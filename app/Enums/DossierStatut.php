<?php

namespace App\Enums;

enum DossierStatut: string
{
    case Brouillon = 'brouillon';
    case Incomplet = 'incomplet';
    case Soumis = 'soumis';
    case Valide = 'valide';
    case RetraitFait = 'retrait_fait';
    case Livre = 'livre';
    case Cloture = 'cloture';
    case Refuse = 'refuse';

    /**
     * Get the human-readable French label for the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon (Accueil / À visiter)',
            self::Incomplet => 'Incomplet (à compléter)',
            self::Soumis => 'Soumis (Attente validation)',
            self::Valide => 'Validé (Attente retrait moto thermique)',
            self::RetraitFait => 'Retrait moto thermique effectué (Attente livraison)',
            self::Livre => 'Livré (Moto électrique remise)',
            self::Cloture => 'Clôturé',
            self::Refuse => 'Refusé',
        };
    }

    /**
     * Compact status badge label for dense table rows and tabs.
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::Incomplet => 'Incomplet',
            self::Soumis => 'Soumis',
            self::Valide => 'Validé',
            self::RetraitFait => 'Retrait fait',
            self::Livre => 'Livré',
            self::Cloture => 'Clôturé',
            self::Refuse => 'Refusé',
        };
    }

    /**
     * Get Tailwind CSS badge classes for the status.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Brouillon => 'bg-gray-100 text-gray-700 border border-gray-200',
            self::Incomplet => 'bg-orange-100 text-orange-800 border border-orange-200',
            self::Soumis => 'bg-yellow-100 text-yellow-800 border border-yellow-200',
            self::Valide => 'bg-primary-50 text-primary border border-primary/20',
            self::RetraitFait => 'bg-sky-100 text-sky-800 border border-sky-200',
            self::Livre => 'bg-emerald-100 text-emerald-800 border border-emerald-200',
            self::Cloture => 'bg-slate-200 text-slate-800 border border-slate-300',
            self::Refuse => 'bg-red-100 text-red-700 border border-red-200',
        };
    }

    /**
     * Strict finite state machine: allowed next statuses from the current state.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Brouillon => [self::Soumis],
            self::Incomplet => [self::Brouillon],
            self::Soumis => [self::Valide, self::Refuse],
            self::Refuse => [self::Brouillon],
            self::Valide => [self::RetraitFait],
            self::RetraitFait => [self::Livre],
            self::Livre => [self::Cloture],
            self::Cloture => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
