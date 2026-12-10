<?php

namespace App\Enums;

enum MotoElectriqueStatut: string
{
    case Disponible = 'disponible';
    case Reservee = 'reservee';
    case Attribuee = 'attribuee';
    case Maintenance = 'maintenance';

    public function label(): string
    {
        return match ($this) {
            self::Disponible => 'Libre / Disponible',
            self::Reservee => 'Réservée',
            self::Attribuee => 'Livrée / Attribuée',
            self::Maintenance => 'En maintenance',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Disponible => 'bg-primary-soft text-primary border border-primary/20',
            self::Reservee => 'bg-indigo-100 text-indigo-800 border border-indigo-200',
            self::Attribuee => 'bg-sky-100 text-sky-800 border border-sky-200',
            self::Maintenance => 'bg-amber-100 text-amber-800 border border-amber-200',
        };
    }

    public function isImmutableDelivered(): bool
    {
        return $this === self::Attribuee;
    }
}
