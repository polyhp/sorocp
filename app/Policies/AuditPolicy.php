<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Activitylog\Models\Activity;

class AuditPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('audit.voir');
    }

    public function view(User $user, Activity $activity): bool
    {
        return $user->can('audit.voir');
    }
}
