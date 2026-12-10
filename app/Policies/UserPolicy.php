<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('utilisateurs.gerer');
    }

    public function create(User $user): bool
    {
        return $user->can('utilisateurs.gerer');
    }

    public function update(User $user, User $target): bool
    {
        return $user->can('utilisateurs.gerer');
    }

    public function toggleStatus(User $user, User $target): bool
    {
        return $user->can('utilisateurs.gerer') && ! $user->is($target);
    }
}
