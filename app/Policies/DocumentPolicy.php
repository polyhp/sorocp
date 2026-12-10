<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;
use App\Queries\DossierFilterQuery;

class DocumentPolicy
{
    public function view(User $user, Document $document): bool
    {
        if (! $user->canAny(['clients.documents.voir', 'documents.imprimer'])) {
            return false;
        }

        $dossier = $document->dossier()->withoutGlobalScopes()->first();

        return $dossier ? DossierFilterQuery::canViewDossier($user, $dossier) : false;
    }

    public function create(User $user): bool
    {
        return $user->canAny(['clients.modifier', 'clients.creer']);
    }

    public function verifyCompliance(User $user, Document $document): bool
    {
        return $user->can('clients.modifier');
    }
}
