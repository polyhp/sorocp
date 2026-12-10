<?php

namespace App\Policies;

use App\Models\MotoElectrique;
use App\Models\User;

class MotoElectriquePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAny(['motos_electriques.voir', 'dossiers.livraison.effectuer']);
    }

    public function create(User $user): bool
    {
        return $user->can('motos_electriques.gerer');
    }

    public function update(User $user, MotoElectrique $motoElectrique): bool
    {
        return $user->can('motos_electriques.gerer');
    }
}
