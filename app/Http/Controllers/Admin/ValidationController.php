<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DocumentType;
use App\Enums\DossierEtapeAvis;
use App\Enums\DossierStatut;
use App\Http\Controllers\Controller;
use App\Models\Dossier;
use App\Queries\DossierFilterQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ValidationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->can('clients.valider'), 403);

        $statutFilter = $request->string('statut')->trim()->toString();
        if ($statutFilter === '') {
            $request->merge(['statut' => DossierStatut::Soumis->value]);
            $statutFilter = DossierStatut::Soumis->value;
        }

        $dossiers = DossierFilterQuery::build($request, $user)
            ->with(['client.localisation', 'garant.localisation', 'motoThermiq', 'contractType', 'avis', 'activeDocuments'])
            ->latest('soumis_at')
            ->orderByDesc('id')
            ->cursorPaginate(15)
            ->withQueryString();

        $counts = [
            'soumis' => Dossier::withoutRoleScope()->where('statut', DossierStatut::Soumis->value)->count(),
            'valides' => Dossier::withoutRoleScope()->where('statut', DossierStatut::Valide->value)->count(),
            'refuses' => Dossier::withoutRoleScope()->where('statut', DossierStatut::Refuse->value)->count(),
        ];

        return view('admin.validation.index', [
            'dossiers' => $dossiers,
            'counts' => $counts,
            'statutFilter' => $statutFilter,
            'search' => $request->string('search')->trim()->toString(),
            'allowedStatuses' => [
                DossierStatut::Soumis,
                DossierStatut::Valide,
                DossierStatut::RetraitFait,
                DossierStatut::Livre,
                DossierStatut::Cloture,
            ],
        ]);
    }

    public function show(Request $request, Dossier $dossier): View
    {
        Gate::authorize('view', $dossier);
        abort_unless($request->user() && $request->user()->can('clients.valider'), 403);

        $dossier->load([
            'client.localisation',
            'garant.localisation',
            'motoThermiq',
            'motoElectrique',
            'contractType',
            'validateur',
            'avis.user',
            'activeDocuments',
        ]);

        $accueilAvis = $dossier->avis->where('etape', DossierEtapeAvis::Accueil)->sortByDesc('id')->values();
        $visiteAvis = $dossier->avis->where('etape', DossierEtapeAvis::Visite)->sortByDesc('id')->first();
        $validationAvis = $dossier->avis->where('etape', DossierEtapeAvis::Validation)->sortByDesc('id')->values();

        $pvVisitePdf = $dossier->activeDocuments->first(
            fn ($doc): bool => $doc->type === DocumentType::DocumentVisiteSigne
        );

        $photoDocs = $dossier->activeDocuments->filter(
            fn ($doc): bool => strtolower((string) $doc->format) !== 'pdf'
        );

        $maxDistance = (int) config('soroc.visite.max_distance_meters', 150);
        $ecart = $visiteAvis?->distance_ecart_metres;
        $ecartIndicator = match (true) {
            $ecart === null => ['level' => 'gray', 'label' => 'Distance GPS non mesurée', 'classes' => 'border-border bg-surface text-muted-foreground'],
            $ecart <= 50 => ['level' => 'green', 'label' => "Écart faible : {$ecart} m (conforme ≤ 50 m)", 'classes' => 'border-emerald-300 bg-emerald-50 text-emerald-900'],
            $ecart <= $maxDistance => ['level' => 'orange', 'label' => "Écart modéré : {$ecart} m (≤ {$maxDistance} m)", 'classes' => 'border-amber-300 bg-amber-50 text-amber-950'],
            default => ['level' => 'red', 'label' => "Écart élevé : {$ecart} m (> {$maxDistance} m)", 'classes' => 'border-destructive/40 bg-destructive/10 text-destructive'],
        };

        return view('admin.validation.show', [
            'dossier' => $dossier,
            'accueilAvis' => $accueilAvis,
            'visiteAvis' => $visiteAvis,
            'validationAvis' => $validationAvis,
            'pvVisitePdf' => $pvVisitePdf,
            'photoDocs' => $photoDocs,
            'ecartIndicator' => $ecartIndicator,
            'maxDistanceMeters' => $maxDistance,
        ]);
    }

    /**
     * Return details for a previously generated contract without generating a new one.
     */
    public function contractStatus(Request $request, Dossier $dossier): JsonResponse
    {
        Gate::authorize('view', $dossier);
        abort_unless($request->user() && $request->user()->can('clients.valider'), 403);

        $dossier->load([
            'activeDocuments' => fn ($q) => $q->where('type', DocumentType::ContratLeasing->value)->latest('id'),
        ]);

        $contratDoc = $dossier->activeDocuments->first();
        $status = $contratDoc ? 'ready' : ($dossier->contrat_pdf_status ?: 'none');

        return response()->json([
            'status' => $status,
            'numero_contrat' => $dossier->numero_contrat,
            'view_url' => $contratDoc
                ? route('admin.documents.show', ['document' => $contratDoc, 'action' => 'print'], false)
                : null,
            'download_url' => $contratDoc
                ? route('admin.documents.show', ['document' => $contratDoc, 'action' => 'download'], false)
                : null,
            'verification_url' => $contratDoc?->verification_token
                ? route('documents.verify', ['token' => $contratDoc->verification_token])
                : ($dossier->contrat_verification_token
                    ? route('contracts.verify', ['token' => $dossier->contrat_verification_token])
                    : null),
            'sha256' => $contratDoc?->sha256,
            'version' => $contratDoc?->version,
        ]);
    }
}
