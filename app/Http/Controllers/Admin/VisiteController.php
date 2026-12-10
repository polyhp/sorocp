<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DossierEtapeAvis;
use App\Enums\DossierStatut;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Dossier;
use App\Models\DossierAvis;
use App\Models\User;
use App\Queries\DossierFilterQuery;
use App\Services\DossierWorkflow;
use App\Services\DossierWorkflowService;
use App\Support\PlusCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VisiteController extends Controller
{
    private const ALLOWED_SORTS = ['created_at', 'numero', 'commune'];

    public function __construct(
        private readonly DossierWorkflowService $workflow,
    ) {}

    /**
     * Visite dashboard: draft dossiers awaiting field inspection, counters, search, sort & cursor pagination.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->can('dossiers.visite.soumettre'), 403);

        $search = $request->string('search')->trim()->toString();
        $communeFilter = $request->string('commune')->trim()->toString();
        $statutFilter = $request->string('statut')->toString() === DossierStatut::Soumis->value
            ? DossierStatut::Soumis->value
            : DossierStatut::Brouillon->value;
        $sort = $request->string('sort')->toString();
        $sortColumn = in_array($sort, self::ALLOWED_SORTS, true) ? $sort : 'created_at';
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';

        $baseQuery = Dossier::withoutRoleScope()
            ->where('statut', $statutFilter)
            ->when(
                DossierFilterQuery::requiresVisitorAssignment($user),
                fn (Builder $query) => $query->where('visite_agent_id', $user->id)
            )
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $sub) use ($search): void {
                    $sub->where('numero', 'like', "%{$search}%")
                        ->orWhereHas('client', function (Builder $c) use ($search): void {
                            $c->where('nom', 'like', "%{$search}%")
                                ->orWhere('prenom', 'like', "%{$search}%")
                                ->orWhere('telephone', 'like', "%{$search}%")
                                ->orWhereHas('localisation', fn (Builder $loc) => $loc
                                    ->where('commune', 'like', "%{$search}%")
                                    ->orWhere('quartier', 'like', "%{$search}%"));
                        })
                        ->orWhereHas('motoThermiq', fn (Builder $m) => $m
                            ->where('immatriculation', 'like', "%{$search}%"));
                });
            })
            ->when($communeFilter !== '', function (Builder $query) use ($communeFilter): void {
                $query->whereHas('client.localisation', fn (Builder $loc) => $loc->where('commune', 'like', "%{$communeFilter}%"));
            });

        if ($sortColumn === 'commune') {
            $baseQuery->orderByRaw(
                "(SELECT COALESCE(l.commune, '') FROM localisations l WHERE l.localisable_type = ? AND l.localisable_id = dossiers.client_id AND l.deleted_at IS NULL ORDER BY l.id DESC LIMIT 1) {$direction}",
                [Client::class]
            );
        } else {
            $baseQuery->orderBy($sortColumn, $direction);
        }

        $dossiers = $baseQuery
            ->with(['client.localisation', 'garant.localisation', 'motoThermiq', 'contractType', 'activeDocuments'])
            ->orderByDesc('id')
            ->cursorPaginate(15)
            ->withQueryString();

        $pendingVisits = Dossier::withoutRoleScope()
            ->where('statut', DossierStatut::Brouillon->value);

        if (! $user->hasRole('admin')) {
            $pendingVisits->where('visite_agent_id', $user->id);
        }

        $counts = [
            'a_visiter' => $pendingVisits->count(),
            'visites_aujourdhui' => DossierAvis::query()
                ->where('etape', DossierEtapeAvis::Visite->value)
                ->whereDate('created_at', now()->toDateString())
                ->count(),
            'soumis_ce_mois' => Dossier::withoutRoleScope()
                ->whereNotNull('soumis_at')
                ->whereYear('soumis_at', now()->year)
                ->whereMonth('soumis_at', now()->month)
                ->count(),
            'seuil_ecart_metres' => (int) config('soroc.visite.max_distance_meters', 150),
        ];

        return view('admin.visites.index', [
            'dossiers' => $dossiers,
            'counts' => $counts,
            'search' => $search,
            'communeFilter' => $communeFilter,
            'statutFilter' => $statutFilter,
            'sort' => $sortColumn,
            'direction' => $direction,
        ]);
    }

    /**
     * Show draft dossiers waiting for a visitor assignment.
     */
    public function affectations(Request $request): View
    {
        abort_unless($request->user()?->can('dossiers.visite.assigner'), 403);

        $dossiers = Dossier::withoutRoleScope()
            ->where('statut', DossierStatut::Brouillon->value)
            ->with(['client', 'motoThermiq', 'visiteAgent'])
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(20);

        return view('admin.visites.affectations', [
            'dossiers' => $dossiers,
            'visiteurs' => User::permission('dossiers.visite.soumettre')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Assign a draft dossier to an active visitor.
     */
    public function affecter(Request $request, Dossier $dossier): RedirectResponse
    {
        abort_unless($request->user()?->can('dossiers.visite.assigner'), 403);

        if ($dossier->statut !== DossierStatut::Brouillon) {
            throw ValidationException::withMessages([
                'dossier' => 'Seuls les dossiers Brouillon peuvent être affectés à un agent Visite.',
            ]);
        }

        $validated = $request->validate([
            'visiteur_id' => ['required', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
        ]);

        $visiteur = User::permission('dossiers.visite.soumettre')
            ->where('is_active', true)
            ->find($validated['visiteur_id']);

        if (! $visiteur) {
            throw ValidationException::withMessages([
                'visiteur_id' => 'Veuillez sélectionner un agent Visite actif.',
            ]);
        }

        $previousVisitorId = $dossier->visite_agent_id;
        $dossier->update(['visite_agent_id' => $visiteur->id]);

        $actionVerb = $previousVisitorId && $previousVisitorId !== $visiteur->id ? 'réaffecté' : 'affecté';

        activity('workflow')
            ->causedBy($request->user())
            ->performedOn($dossier)
            ->event('visitor_assigned')
            ->withProperties([
                'visiteur_precedent_id' => $previousVisitorId,
                'visiteur_id' => $visiteur->id,
            ])
            ->log("Dossier {$dossier->numero} {$actionVerb} à l'agent Visite {$visiteur->name}");

        $redirectRoute = $request->input('redirect_to') === 'dossiers'
            ? route('admin.dossiers.index', ['tab' => 'assignation', 'assign_filter' => $request->input('assign_filter', 'non_assignes')])
            : route('admin.visites.affectations');

        return redirect($redirectRoute)
            ->with('success', "Le dossier {$dossier->numero} a été {$actionVerb} à {$visiteur->name}.");
    }

    /**
     * Assign several draft dossiers to one active visitor atomically.
     */
    public function affecterPlusieurs(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('dossiers.visite.assigner'), 403);

        $validated = $request->validate([
            'visiteur_id' => ['required', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'dossier_ids' => ['required', 'array', 'min:1', 'max:100'],
            'dossier_ids.*' => ['required', 'integer', 'distinct', Rule::exists('dossiers', 'id')],
        ]);

        $visiteur = User::permission('dossiers.visite.soumettre')
            ->where('is_active', true)
            ->find($validated['visiteur_id']);

        if (! $visiteur) {
            throw ValidationException::withMessages([
                'visiteur_id' => 'Veuillez sélectionner un agent Visite actif.',
            ]);
        }

        $dossierIds = array_map('intval', $validated['dossier_ids']);
        $updatedCount = DB::transaction(function () use ($dossierIds, $request, $visiteur): int {
            $dossiers = Dossier::withoutRoleScope()
                ->whereIn('id', $dossierIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($dossiers->count() !== count($dossierIds)) {
                throw ValidationException::withMessages([
                    'dossier_ids' => 'Un ou plusieurs dossiers sélectionnés ne sont plus disponibles.',
                ]);
            }

            if ($dossiers->contains(fn (Dossier $dossier): bool => $dossier->statut !== DossierStatut::Brouillon)) {
                throw ValidationException::withMessages([
                    'dossier_ids' => 'Tous les dossiers sélectionnés doivent être au statut Brouillon.',
                ]);
            }

            foreach ($dossiers as $dossier) {
                $previousVisitorId = $dossier->visite_agent_id;
                $dossier->update(['visite_agent_id' => $visiteur->id]);

                $actionVerb = $previousVisitorId && $previousVisitorId !== $visiteur->id ? 'réaffecté' : 'affecté';

                activity('workflow')
                    ->causedBy($request->user())
                    ->performedOn($dossier)
                    ->event('visitor_assigned')
                    ->withProperties([
                        'visiteur_precedent_id' => $previousVisitorId,
                        'visiteur_id' => $visiteur->id,
                    ])
                    ->log("Dossier {$dossier->numero} {$actionVerb} à l'agent Visite {$visiteur->name}");
            }

            return $dossiers->count();
        });

        return redirect()
            ->route('admin.visites.affectations')
            ->with('success', "{$updatedCount} dossiers ont été affectés à {$visiteur->name}.");
    }

    /**
     * Unassign a draft dossier from its current visitor.
     */
    public function desaffecter(Request $request, Dossier $dossier): RedirectResponse
    {
        abort_unless($request->user()?->can('dossiers.visite.assigner'), 403);

        if ($dossier->statut !== DossierStatut::Brouillon) {
            throw ValidationException::withMessages([
                'dossier' => 'Seuls les dossiers Brouillon peuvent être désassignés.',
            ]);
        }

        $previousVisitorId = $dossier->visite_agent_id;
        $dossier->update(['visite_agent_id' => null]);

        if ($previousVisitorId !== null) {
            activity('workflow')
                ->causedBy($request->user())
                ->performedOn($dossier)
                ->event('visitor_unassigned')
                ->withProperties([
                    'visiteur_precedent_id' => $previousVisitorId,
                ])
                ->log("Dossier {$dossier->numero} désassigné de son agent Visite");
        }

        $redirectRoute = $request->input('redirect_to') === 'dossiers'
            ? route('admin.dossiers.index', ['tab' => 'assignation', 'assign_filter' => $request->input('assign_filter', 'assignes')])
            : route('admin.visites.affectations');

        return redirect($redirectRoute)
            ->with('success', "Le dossier {$dossier->numero} a été désassigné.");
    }

    /**
     * Field inspection sheet for a specific dossier.
     */
    public function show(Request $request, Dossier $dossier): View
    {
        Gate::authorize('view', $dossier);
        abort_unless($request->user() && $request->user()->can('dossiers.visite.soumettre'), 403);

        $dossier->load([
            'client.localisation',
            'garant.localisation',
            'motoThermiq',
            'contractType',
            'activeDocuments',
            'avis.user',
        ]);

        $pvVisitePdf = $dossier->activeDocuments->firstWhere('type', \App\Enums\DocumentType::DocumentVisiteSigne);

        return view('admin.visites.show', [
            'dossier' => $dossier,
            'pvVisitePdf' => $pvVisitePdf,
            'maxDistanceMeters' => (int) config('soroc.visite.max_distance_meters', 150),
        ]);
    }

    /**
     * Allow Visite role to correct client domicile localisation with explicit before/after audit logging.
     */
    public function correctLocation(Request $request, Dossier $dossier): JsonResponse|RedirectResponse
    {
        Gate::authorize('submitVisite', $dossier);

        $validated = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'code_unique_map' => ['nullable', 'string', 'max:20'],
            'precision_metres' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'commune' => ['nullable', 'string', 'max:120'],
            'quartier' => ['nullable', 'string', 'max:120'],
            'departement' => ['nullable', 'string', 'max:120'],
            'point_de_repere' => ['nullable', 'string', 'max:255'],
            'source' => ['nullable', Rule::in(['GPS', 'CARTE', 'RECHERCHE'])],
            'motif_correction' => ['nullable', 'string', 'max:500'],
        ]);

        if ((! isset($validated['latitude']) || ! isset($validated['longitude'])) && ! empty($validated['code_unique_map'])) {
            $decoded = PlusCode::decode($validated['code_unique_map']);
            if ($decoded !== null) {
                $validated['latitude'] = $decoded['latitude'];
                $validated['longitude'] = $decoded['longitude'];
            }
        }

        if (! isset($validated['latitude'], $validated['longitude'])) {
            throw ValidationException::withMessages([
                'code_unique_map' => 'Veuillez cliquer sur « Ma position », choisir sur la carte ou saisir un Code unique Map valide.',
            ]);
        }

        if (empty($validated['point_de_repere'])) {
            $validated['point_de_repere'] = $dossier->client?->localisation?->point_de_repere ?: 'Position mise à jour';
        }

        $localisation = $this->workflow->correctClientLocalisationByVisite(
            $dossier,
            $request->user(),
            $validated,
            $validated['motif_correction'] ?? null,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'updated',
                'message' => 'Localisation client corrigée et journalisée.',
                'localisation' => [
                    'latitude' => $localisation->latitude,
                    'longitude' => $localisation->longitude,
                    'commune' => $localisation->commune,
                    'quartier' => $localisation->quartier,
                    'point_de_repere' => $localisation->point_de_repere,
                ],
            ]);
        }

        return redirect()
            ->route('admin.visites.show', $dossier)
            ->with('success', 'La localisation du client a été corrigée et journalisée dans l\'audit.');
    }

    /**
     * Idempotent API endpoint used by online form and IndexedDB offline sync queue.
     */
    public function syncOffline(Request $request, int $dossier): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->can('dossiers.visite.soumettre'), 403);

        $freshDossier = Dossier::withoutRoleScope()->findOrFail($dossier);
        if (! $user->hasRole('admin') && $freshDossier->visite_agent_id !== $user->id) {
            return response()->json([
                'status' => 'forbidden',
                'message' => 'Ce dossier n’est pas affecté à votre compte Visite. Demandez à un gestionnaire de l’affecter avant la soumission.',
            ], 403);
        }

        $validated = $request->validate([
            'sync_token' => ['required', 'string', 'max:80'],
            'version' => ['required', 'integer', 'min:1'],
            'avis' => ['required', 'string', 'min:5', 'max:2000'],
            'note' => ['nullable', 'integer', 'min:1', 'max:5'],
            'checklist' => ['nullable', 'array'],
            'gps_visite_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'gps_visite_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'code_unique_map' => ['nullable', 'string', 'max:20'],
            'gps_visite_precision_metres' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'gps_visite_captured_at' => ['nullable', 'date'],
            'gps_garant_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'gps_garant_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'code_unique_map_garant' => ['nullable', 'string', 'max:20'],
            'gps_garant_precision_metres' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'commentaire_ecart' => ['nullable', 'string', 'max:1000'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['file', 'max:5120'],
            'signature_agent' => ['required', 'string', 'max:300000'],
            'signature_client' => ['required', 'string', 'max:300000'],
            'signature_garant' => ['required', 'string', 'max:300000'],
            'correction_localisation' => ['nullable', 'array'],
            'correction_localisation.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'correction_localisation.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'correction_localisation.commune' => ['nullable', 'string', 'max:120'],
            'correction_localisation.quartier' => ['nullable', 'string', 'max:120'],
            'correction_localisation.point_de_repere' => ['nullable', 'string', 'max:255'],
            'correction_localisation.motif' => ['nullable', 'string', 'max:500'],
        ], [
            'sync_token.required' => 'La référence de synchronisation est absente. Rechargez la fiche de visite.',
            'version.required' => 'La version du dossier est absente. Rechargez la fiche de visite.',
            'avis.required' => 'Veuillez saisir votre avis de visite à domicile avant de soumettre.',
            'avis.min' => 'L’avis de visite doit contenir au moins 5 caractères.',
            'avis.max' => 'L’avis de visite ne peut pas dépasser 2 000 caractères.',
            'signature_agent.required' => 'La signature de l’agent de visite est obligatoire.',
            'signature_client.required' => 'La signature du client est obligatoire.',
            'signature_garant.required' => 'La signature du garant est obligatoire.',
            'photos.max' => 'Vous pouvez joindre au maximum 5 photos de visite.',
            'photos.*.max' => 'Chaque photo de visite ne doit pas dépasser 5 Mo.',
        ]);

        $syncToken = trim((string) $validated['sync_token']);
        $existingSync = DossierAvis::query()->where('sync_token', $syncToken)->first();

        if ($existingSync !== null) {
            if ($existingSync->dossier_id !== $freshDossier->id) {
                return response()->json([
                    'status' => 'validation_error',
                    'message' => 'Ce jeton de synchronisation est déjà utilisé sur un autre dossier.',
                ], 422);
            }

            return response()->json([
                'status' => 'already_synced',
                'message' => 'Visite déjà synchronisée (rejeu idempotent).',
                'dossier' => [
                    'id' => $freshDossier->id,
                    'numero' => $freshDossier->numero,
                    'statut' => $freshDossier->statut->value,
                    'version' => $freshDossier->version,
                ],
                'distance_ecart_metres' => $existingSync->distance_ecart_metres,
            ]);
        }

        if ($freshDossier->statut !== DossierStatut::Brouillon
            || (int) $freshDossier->version !== (int) $validated['version']) {
            return response()->json([
                'status' => 'conflict',
                'conflict' => true,
                'message' => "Conflit détecté : le dossier {$freshDossier->numero} a déjà été modifié sur le serveur (v{$freshDossier->version}, statut {$freshDossier->statut->shortLabel()}).",
                'current_version' => $freshDossier->version,
                'current_statut' => $freshDossier->statut->value,
            ], 409);
        }

        Gate::authorize('submitVisite', $freshDossier);

        $gpsLat = $validated['gps_visite_lat'] ?? null;
        $gpsLng = $validated['gps_visite_lng'] ?? null;

        if (($gpsLat === null || $gpsLng === null) && ! empty($validated['code_unique_map'])) {
            $decoded = PlusCode::decode($validated['code_unique_map']);
            if ($decoded !== null) {
                $gpsLat = $decoded['latitude'];
                $gpsLng = $decoded['longitude'];
            }
        }

        $gpsGarantLat = $validated['gps_garant_lat'] ?? null;
        $gpsGarantLng = $validated['gps_garant_lng'] ?? null;
        if (($gpsGarantLat === null || $gpsGarantLng === null) && ! empty($validated['code_unique_map_garant'])) {
            $decodedGarant = PlusCode::decode($validated['code_unique_map_garant']);
            if ($decodedGarant !== null) {
                $gpsGarantLat = $decodedGarant['latitude'];
                $gpsGarantLng = $decodedGarant['longitude'];
            }
        }

        try {
            $updated = DossierWorkflow::transition($freshDossier, 'soumettre', $user, [
                'version' => (int) $validated['version'],
                'sync_token' => $syncToken,
                'avis' => $validated['avis'],
                'note' => $validated['note'] ?? null,
                'checklist' => $validated['checklist'] ?? null,
                'gps_visite_lat' => $gpsLat,
                'gps_visite_lng' => $gpsLng,
                'code_unique_map' => $validated['code_unique_map'] ?? null,
                'gps_visite_precision_metres' => $validated['gps_visite_precision_metres'] ?? null,
                'gps_visite_captured_at' => $validated['gps_visite_captured_at'] ?? null,
                'gps_garant_lat' => $gpsGarantLat,
                'gps_garant_lng' => $gpsGarantLng,
                'code_unique_map_garant' => $validated['code_unique_map_garant'] ?? null,
                'gps_garant_precision_metres' => $validated['gps_garant_precision_metres'] ?? null,
                'commentaire_ecart' => $validated['commentaire_ecart'] ?? null,
                'photos' => $request->file('photos', []),
                'signature_agent' => $validated['signature_agent'],
                'signature_client' => $validated['signature_client'],
                'signature_garant' => $validated['signature_garant'],
                'correction_localisation' => $validated['correction_localisation'] ?? null,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'validation_error',
                'message' => collect($e->errors())->flatten()->first() ?? 'Données de visite invalides.',
                'errors' => $e->errors(),
            ], 422);
        }

        $latestAvis = $updated->avis()->where('etape', DossierEtapeAvis::Visite->value)->latest('id')->first();

        return response()->json([
            'status' => 'synced',
            'message' => "Le dossier {$updated->numero} a été synchronisé et soumis pour validation.",
            'dossier' => [
                'id' => $updated->id,
                'numero' => $updated->numero,
                'statut' => $updated->statut->value,
                'version' => $updated->version,
            ],
            'distance_ecart_metres' => $latestAvis?->distance_ecart_metres,
        ]);
    }
}
