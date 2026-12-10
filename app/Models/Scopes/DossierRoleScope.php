<?php

namespace App\Models\Scopes;

use App\Queries\DossierFilterQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class DossierRoleScope implements Scope
{
    /**
     * Restrict dossier queries automatically to statuses authorized for the authenticated user's role.
     *
     * @param  Builder<Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (! auth()->hasUser()) {
            return;
        }

        $user = auth()->user();
        $allowedValues = DossierFilterQuery::visibleStatusValuesFor($user);

        $builder->whereIn($builder->qualifyColumn('statut'), $allowedValues);

        if (DossierFilterQuery::requiresVisitorAssignment($user)) {
            $builder->where($builder->qualifyColumn('visite_agent_id'), $user->id);
        }
    }
}
