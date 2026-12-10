<?php

namespace App\Enums;

enum DossierEtapeAvis: string
{
    case Accueil = 'accueil';
    case Visite = 'visite';
    case Validation = 'validation';
    case Retrait = 'retrait';
    case Livraison = 'livraison';

    public function label(): string
    {
        return match ($this) {
            self::Accueil => 'Accueil (Inscription)',
            self::Visite => 'Visite à domicile',
            self::Validation => 'Validation',
            self::Retrait => 'Retrait moto thermique',
            self::Livraison => 'Livraison moto électrique',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Accueil => 'soft',
            self::Visite => 'warning',
            self::Validation => 'primary',
            self::Retrait => 'outline',
            self::Livraison => 'brand',
        };
    }
}
