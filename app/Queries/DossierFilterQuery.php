<?php

namespace App\Queries;

use App\Enums\DossierStatut;
use App\Models\Client;
use App\Models\Dossier;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class DossierFilterQuery
{
    /**
     * Allowed dossier status filters scoped by user role AND explicit granular permissions.
     *
     * @return array<int, DossierStatut>
     */
    public static function visibleStatusesFor(?User $user): array
    {
        if (! $user
            || $user->hasAnyRole(['admin', 'accueil', 'secretariat', 'secretaire'])
            || $user->canAny(['clients.creer', 'clients.modifier', 'documents.imprimer', 'exports.pdf', 'dossiers.reouvrir'])) {
            return DossierStatut::cases();
        }

        $statuses = [];

        if ($user->hasRole('visite') || $user->can('dossiers.visite.soumettre')) {
            $statuses[] = DossierStatut::Brouillon;
        }

        if ($user->hasRole('validation') || $user->can('clients.valider')) {
            $statuses[] = DossierStatut::Soumis;
            $statuses[] = DossierStatut::Valide;
            $statuses[] = DossierStatut::RetraitFait;
            $statuses[] = DossierStatut::Livre;
            $statuses[] = DossierStatut::Cloture;
        }

        if ($user->hasRole('retrait') || $user->can('dossiers.retrait.effectuer')) {
            $statuses[] = DossierStatut::Valide;
            $statuses[] = DossierStatut::RetraitFait;
        }

        if ($user->hasRole('livraison') || $user->canAny(['dossiers.livraison.effectuer', 'dossiers.cloturer'])) {
            $statuses[] = DossierStatut::RetraitFait;
            $statuses[] = DossierStatut::Livre;
            $statuses[] = DossierStatut::Cloture;
        }

        return $statuses !== []
            ? collect($statuses)->unique(fn (DossierStatut $s): string => $s->value)->values()->all()
            : DossierStatut::cases();
    }

    /**
     * @return array<int, string>
     */
    public static function visibleStatusValuesFor(?User $user): array
    {
        return array_map(
            fn (DossierStatut $s): string => $s->value,
            self::visibleStatusesFor($user)
        );
    }

    /**
     * Can the given user view the given dossier under role and permission visibility rules?
     */
    public static function canViewDossier(User $user, Dossier $dossier): bool
    {
        if (self::requiresVisitorAssignment($user) && $dossier->visite_agent_id !== $user->id) {
            return false;
        }

        if (($user->hasRole('visite') || $user->can('dossiers.visite.soumettre'))
            && $dossier->visite_agent_id === $user->id
            && $dossier->statut === DossierStatut::Soumis) {
            return true;
        }

        $allowed = array_map(
            fn (DossierStatut $s): string => $s->value,
            self::visibleStatusesFor($user)
        );

        return in_array($dossier->statut->value, $allowed, true);
    }

    public static function requiresVisitorAssignment(User $user): bool
    {
        if ($user->hasAnyRole(['admin', 'accueil', 'validation', 'retrait', 'livraison', 'secretariat', 'secretaire'])) {
            return false;
        }

        return $user->hasRole('visite') || $user->can('dossiers.visite.soumettre');
    }

    /**
     * Build a filtered, role-scoped Eloquent query for dossiers (shared between UI and PDF export).
     *
     * @return Builder<Dossier>
     */
    public static function build(Request $request, ?User $user = null, bool $includeIncomplete = false): Builder
    {
        $search = $request->string('search')->trim()->toString();
        $statutFilter = $request->string('statut')->trim()->toString();
        $commune = $request->string('commune')->trim()->toString();
        $quartier = $request->string('quartier')->trim()->toString();
        $contractTypeId = $request->integer('contract_type_id');
        $dateDebut = $request->string('date_debut')->trim()->toString();
        $dateFin = $request->string('date_fin')->trim()->toString();

        $allowedStatuses = array_map(
            fn (DossierStatut $s): string => $s->value,
            self::visibleStatusesFor($user)
        );

        $query = Dossier::query()
            ->whereIn('statut', $allowedStatuses);

        if (! $includeIncomplete) {
            $query->where('statut', '!=', DossierStatut::Incomplet->value);
        }

        return $query
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery
                        ->where('numero', 'like', "%{$search}%")
                        ->orWhereHas('client', function (Builder $clientQuery) use ($search): void {
                            $clientQuery
                                ->where('nom', 'like', "%{$search}%")
                                ->orWhere('prenom', 'like', "%{$search}%")
                                ->orWhere('telephone', 'like', "%{$search}%")
                                ->orWhere('cip_hash', Client::hashCip($search));
                        })
                        ->orWhereHas('motoThermiq', function (Builder $motoQuery) use ($search): void {
                            $motoQuery
                                ->where('immatriculation', 'like', "%{$search}%")
                                ->orWhere('numero_chassis', 'like', "%{$search}%");
                        })
                        ->orWhereHas('motoElectrique', function (Builder $elecQuery) use ($search): void {
                            $elecQuery
                                ->where('numero_chassis', 'like', "%{$search}%")
                                ->orWhere('immatriculation', 'like', "%{$search}%");
                        });
                });
            })
            ->when(
                DossierStatut::tryFrom($statutFilter) !== null && in_array($statutFilter, $allowedStatuses, true),
                fn (Builder $query) => $query->where('statut', $statutFilter)
            )
            ->when($commune !== '', function (Builder $query) use ($commune): void {
                $query->whereHas('client.localisation', fn (Builder $locQuery) => $locQuery->where('commune', 'like', "%{$commune}%"));
            })
            ->when($quartier !== '', function (Builder $query) use ($quartier): void {
                $query->whereHas('client.localisation', fn (Builder $locQuery) => $locQuery->where('quartier', 'like', "%{$quartier}%"));
            })
            ->when($contractTypeId > 0, fn (Builder $query) => $query->where('contract_type_id', $contractTypeId))
            ->when($dateDebut !== '', fn (Builder $query) => $query->whereDate('created_at', '>=', $dateDebut))
            ->when($dateFin !== '', fn (Builder $query) => $query->whereDate('created_at', '<=', $dateFin));
    }
}
