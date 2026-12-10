<?php

namespace App\Policies;

use App\Enums\DocumentType;
use App\Enums\DossierStatut;
use App\Models\Dossier;
use App\Models\User;
use App\Queries\DossierFilterQuery;

class DossierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('clients.voir');
    }

    public function view(User $user, Dossier $dossier): bool
    {
        $canViewAssignedVisit = $user->can('dossiers.visite.soumettre')
            && in_array($dossier->statut, [DossierStatut::Brouillon, DossierStatut::Soumis], true)
            && ($user->hasRole('admin') || $dossier->visite_agent_id === $user->id);

        return ($user->can('clients.voir') || $canViewAssignedVisit)
            && DossierFilterQuery::canViewDossier($user, $dossier);
    }

    public function create(User $user): bool
    {
        return $user->can('clients.creer');
    }

    public function update(User $user, Dossier $dossier): bool
    {
        if (! $user->can('clients.modifier')) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->hasRole('accueil') && ! $user->canAny(['clients.valider', 'dossiers.retrait.effectuer', 'dossiers.livraison.effectuer'])) {
            return in_array($dossier->statut, [DossierStatut::Brouillon, DossierStatut::Incomplet, DossierStatut::Refuse], true);
        }

        return true;
    }

    public function submitVisite(User $user, Dossier $dossier): bool
    {
        return $user->can('dossiers.visite.soumettre')
            && $dossier->statut === DossierStatut::Brouillon
            && ($user->hasRole('admin') || $dossier->visite_agent_id === $user->id);
    }

    public function validateOrRefuse(User $user, Dossier $dossier): bool
    {
        return $user->can('clients.valider') && $dossier->statut === DossierStatut::Soumis;
    }

    public function reopen(User $user, Dossier $dossier): bool
    {
        return $user->can('dossiers.reouvrir') && $dossier->statut === DossierStatut::Refuse;
    }

    public function retire(User $user, Dossier $dossier): bool
    {
        return $user->can('dossiers.retrait.effectuer') && $dossier->statut === DossierStatut::Valide;
    }

    public function deliver(User $user, Dossier $dossier): bool
    {
        return $user->can('dossiers.livraison.effectuer') && $dossier->statut === DossierStatut::RetraitFait;
    }

    public function close(User $user, Dossier $dossier): bool
    {
        return $user->can('dossiers.cloturer') && $dossier->statut === DossierStatut::Livre;
    }

    /**
     * Authorize uploading/replacing documents, including post-contract signed scans by Accueil.
     */
    public function uploadSigned(User $user, Dossier $dossier, ?DocumentType $documentType = null): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        $signedPostContractTypes = [
            DocumentType::ContratLeasing,
            DocumentType::AttestationMiseDisposition,
            DocumentType::BordereauLivraison,
            DocumentType::BordereauRetrait,
            DocumentType::DroitTaxiElectrique,
        ];

        $isPostContractScan = $documentType !== null && in_array($documentType, $signedPostContractTypes, true);

        if ($isPostContractScan) {
            if ($user->hasRole('secretariat') && ! $user->canAny([
                'clients.modifier',
                'clients.creer',
                'dossiers.retrait.effectuer',
                'dossiers.livraison.effectuer',
            ])) {
                return false;
            }

            if ($documentType === DocumentType::BordereauRetrait && $user->can('dossiers.retrait.effectuer')) {
                if (in_array($dossier->statut, [DossierStatut::Valide, DossierStatut::RetraitFait], true)) {
                    return true;
                }
            }

            if (in_array($documentType, [
                DocumentType::AttestationMiseDisposition,
                DocumentType::BordereauLivraison,
                DocumentType::DroitTaxiElectrique,
            ], true) && $user->can('dossiers.livraison.effectuer')) {
                if (in_array($dossier->statut, [DossierStatut::RetraitFait, DossierStatut::Livre], true)) {
                    return true;
                }
            }

            if ($user->canAny(['clients.modifier', 'clients.creer'])) {
                return in_array($dossier->statut, [
                    DossierStatut::Valide,
                    DossierStatut::RetraitFait,
                    DossierStatut::Livre,
                    DossierStatut::Cloture,
                ], true);
            }

            return false;
        }

        return $this->update($user, $dossier);
    }
}
