<?php

namespace App\Http\Controllers;

use App\Enums\DossierStatut;
use App\Enums\MotoElectriqueStatut;
use App\Models\Dossier;
use App\Models\MotoElectrique;
use App\Queries\DossierFilterQuery;
use App\Support\SorocCache;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $role = $user?->getRoleNames()->first() ?? 'aucun';

        $queueDossiers = DossierFilterQuery::build($request, $user)
            ->with(['client', 'motoThermiq', 'motoElectrique', 'contractType', 'activeDocuments'])
            ->latest('id')
            ->limit(10)
            ->get();

        $statutCounts = SorocCache::dossierStatutCounts();

        $focusStatuts = match ($role) {
            'accueil' => [DossierStatut::Brouillon, DossierStatut::Refuse],
            'visite' => [DossierStatut::Brouillon],
            'validation' => [DossierStatut::Soumis],
            'retrait' => [DossierStatut::Valide],
            'livraison' => [DossierStatut::RetraitFait, DossierStatut::Livre],
            default => DossierStatut::cases(),
        };

        $actionQueue = $queueDossiers->filter(
            fn (Dossier $d): bool => in_array($d->statut, $focusStatuts, true)
        )->values();

        $availableMotosCount = MotoElectrique::query()
            ->where('statut', MotoElectriqueStatut::Disponible->value)
            ->count();

        $slaDays = max(1, (int) config('soroc.sla_pending_days', 3));
        $slaCutoff = now()->subDays($slaDays);

        $slaOverdueDossiers = DossierFilterQuery::build($request, $user)
            ->with(['client'])
            ->whereIn('statut', [
                DossierStatut::Brouillon->value,
                DossierStatut::Soumis->value,
                DossierStatut::Valide->value,
                DossierStatut::RetraitFait->value,
            ])
            ->where('updated_at', '<=', $slaCutoff)
            ->orderBy('updated_at')
            ->limit(10)
            ->get();

        $totalDossiers = max(1, array_sum($statutCounts));
        $funnelStages = collect([
            DossierStatut::Brouillon,
            DossierStatut::Soumis,
            DossierStatut::Valide,
            DossierStatut::RetraitFait,
            DossierStatut::Livre,
            DossierStatut::Cloture,
            DossierStatut::Refuse,
        ])->map(function (DossierStatut $st) use ($statutCounts, $totalDossiers): array {
            $count = (int) ($statutCounts[$st->value] ?? 0);

            return [
                'statut' => $st,
                'label' => $st->shortLabel(),
                'count' => $count,
                'percent' => (int) round(($count / $totalDossiers) * 100),
            ];
        })->all();

        $unreadNotifications = $user?->unreadNotifications()->latest()->limit(5)->get() ?? collect();

        return view('dashboard', [
            'role' => $role,
            'statutCounts' => $statutCounts,
            'actionQueue' => $actionQueue,
            'availableMotosCount' => $availableMotosCount,
            'unreadNotifications' => $unreadNotifications,
            'slaDays' => $slaDays,
            'slaOverdueDossiers' => $slaOverdueDossiers,
            'funnelStages' => $funnelStages,
        ]);
    }
}
