<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DossierStatut;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Inscription\Step2ClientRequest;
use App\Http\Requests\Admin\Inscription\Step3GarantRequest;
use App\Http\Requests\Admin\Inscription\Step4MotoRequest;
use App\Http\Requests\Admin\Inscription\Step5ContractRequest;
use App\Models\Client;
use App\Models\Document;
use App\Models\Dossier;
use App\Models\Garant;
use App\Models\MotoElectrique;
use App\Models\MotoThermiq;
use App\Models\User;
use App\Queries\DossierFilterQuery;
use App\Services\DossierOnboardingService;
use App\Services\PaymentCalendar;
use App\Support\AuditPresenter;
use App\Support\SorocCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DossierController extends Controller
{
    private const ALLOWED_SORTS = ['created_at', 'numero', 'statut', 'date_debut'];

    public function __construct(
        private readonly DossierOnboardingService $onboarding,
        private readonly PaymentCalendar $calendar,
    ) {}

    /**
     * Display a searchable, filterable, sortable, paginated list of client dossiers without N+1 queries.
     */
    public function index(Request $request): View|Response
    {
        $user = $request->user();
        $search = $request->string('search')->trim()->toString();
        $statutFilter = $request->string('statut')->trim()->toString();
        $commune = $request->string('commune')->trim()->toString();
        $quartier = $request->string('quartier')->trim()->toString();
        $contractTypeId = $request->integer('contract_type_id');
        $dateDebut = $request->string('date_debut')->trim()->toString();
        $dateFin = $request->string('date_fin')->trim()->toString();

        $sort = $request->string('sort')->toString();
        $sortColumn = in_array($sort, self::ALLOWED_SORTS, true) ? $sort : 'created_at';
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';

        $visibleStatuses = array_values(array_filter(
            DossierFilterQuery::visibleStatusesFor($user),
            fn (DossierStatut $s): bool => $s !== DossierStatut::Incomplet
        ));
        $canAssign = $user?->can('dossiers.visite.assigner') ?? false;
        $requestedTab = $request->string('tab')->toString();
        $activeTab = in_array($requestedTab, ['assignation', 'incomplets'], true) && ($canAssign || $requestedTab === 'incomplets')
            ? $requestedTab
            : 'liste';
        $assignFilter = in_array($request->string('assign_filter')->toString(), ['non_assignes', 'assignes', 'tous'], true)
            ? $request->string('assign_filter')->toString()
            : 'non_assignes';

        $unassignedCount = $canAssign
            ? Dossier::withoutRoleScope()
                ->where('statut', DossierStatut::Brouillon->value)
                ->whereNull('visite_agent_id')
                ->count()
            : 0;

        $assignDossiers = null;
        $visiteurs = collect();
        $incompleteCount = Dossier::withoutRoleScope()
            ->where('statut', DossierStatut::Incomplet->value)
            ->count();

        if ($activeTab === 'assignation') {
            $assignDossiers = Dossier::withoutRoleScope()
                ->where('statut', DossierStatut::Brouillon->value)
                ->when($assignFilter === 'non_assignes', fn ($q) => $q->whereNull('visite_agent_id'))
                ->when($assignFilter === 'assignes', fn ($q) => $q->whereNotNull('visite_agent_id'))
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($sub) use ($search): void {
                        $sub->where('numero', 'like', "%{$search}%")
                            ->orWhereHas('client', function ($c) use ($search): void {
                                $c->where('nom', 'like', "%{$search}%")
                                    ->orWhere('prenom', 'like', "%{$search}%")
                                    ->orWhere('telephone', 'like', "%{$search}%");
                            })
                            ->orWhereHas('motoThermiq', fn ($m) => $m->where('immatriculation', 'like', "%{$search}%"));
                    });
                })
                ->with(['client', 'motoThermiq', 'visiteAgent', 'activeDocuments'])
                ->latest('created_at')
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString();

            $visiteurs = User::permission('dossiers.visite.soumettre')
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
        }

        $dossierQuery = DossierFilterQuery::build(
            $request,
            $user,
            $activeTab === 'incomplets'
        );

        if ($activeTab === 'incomplets') {
            $dossierQuery->where('statut', DossierStatut::Incomplet->value);
        }

        $dossiers = $dossierQuery
            ->with(['client', 'motoThermiq', 'motoElectrique', 'contractType', 'visiteAgent', 'activeDocuments'])            ->orderBy($sortColumn, $direction)
            ->orderByDesc('id')
            ->cursorPaginate(15)
            ->withQueryString();

        $view = view('admin.dossiers.index', [
            'dossiers' => $dossiers,
            'activeTab' => $activeTab,
            'assignFilter' => $assignFilter,
            'unassignedCount' => $unassignedCount,
            'assignDossiers' => $assignDossiers,
            'visiteurs' => $visiteurs,
            'incompleteCount' => $incompleteCount,
            'search' => $search,
            'statutFilter' => $statutFilter,
            'commune' => $commune,
            'quartier' => $quartier,
            'contractTypeId' => $contractTypeId > 0 ? (string) $contractTypeId : '',
            'dateDebut' => $dateDebut,
            'dateFin' => $dateFin,
            'sort' => $sortColumn,
            'direction' => $direction,
            'statuts' => collect($visibleStatuses)
                ->reject(fn (DossierStatut $statut): bool => $statut === DossierStatut::Incomplet)
                ->values()
                ->all(),
            'statutCounts' => SorocCache::dossierStatutCounts(),
            'contractTypes' => SorocCache::contractTypes(),
        ]);

        if ($request->header('X-Live-Fragment') === '1') {
            return response($view->fragment('results'));
        }

        return $view;
    }

    /**
     * Display complete tabbed dossier details and chronological audit history.
     */
    public function show(Request $request, Dossier $dossier): View
    {
        $user = $request->user();
        Gate::authorize('view', $dossier);

        $dossier->load([
            'client.localisation',
            'garant.localisation',
            'motoThermiq',
            'motoElectrique',
            'contractType',
            'validateur',
            'retraitAgent',
            'livraisonAgent',
            'clotureAgent',
            'agent',
            'avis.user',
            'activeDocuments.verificateur',
            'documents' => fn ($q) => $q->where('est_archive', true)->latest('archived_at'),
        ]);

        $canViewHistory = $user?->can('clients.historique.voir') ?? false;
        $auditLogs = collect();
        $presentedAuditLogs = collect();

        $contractTypes = SorocCache::activeContractTypes();

        $availableElectricMotos = ($dossier->statut === DossierStatut::RetraitFait && ($user?->can('dossiers.livraison.effectuer') || $user?->hasRole('admin')))
            ? MotoElectrique::query()->disponibles()->orderBy('modele')->limit(50)->get()
            : collect();

        if ($canViewHistory) {
            $documentIds = $dossier->documents()->pluck('id')->all();

            $auditLogs = Activity::query()
                ->with(['causer', 'subject'])
                ->where(function ($query) use ($dossier, $documentIds): void {
                    $query->where(fn ($q) => $q->where('subject_type', Dossier::class)->where('subject_id', $dossier->id));

                    if ($dossier->client_id) {
                        $query->orWhere(fn ($q) => $q->where('subject_type', Client::class)->where('subject_id', $dossier->client_id));
                    }

                    if ($dossier->garant_id) {
                        $query->orWhere(fn ($q) => $q->where('subject_type', Garant::class)->where('subject_id', $dossier->garant_id));
                    }

                    if ($dossier->moto_thermiq_id) {
                        $query->orWhere(fn ($q) => $q->where('subject_type', MotoThermiq::class)->where('subject_id', $dossier->moto_thermiq_id));
                    }

                    if ($documentIds !== []) {
                        $query->orWhere(fn ($q) => $q->where('subject_type', Document::class)->whereIn('subject_id', $documentIds));
                    }
                })
                ->latest('id')
                ->limit(100)
                ->get();

            $userNames = SorocCache::userNames();
            $contractTypeNames = SorocCache::contractTypeNames();

            $presentedAuditLogs = $auditLogs->map(fn (Activity $activity): array => [
                'activity' => $activity,
                'presented' => AuditPresenter::present($activity, $userNames, $contractTypeNames),
            ]);
        }

        $activeTab = $request->string('tab')->toString();
        $allowedTabs = ['informations', 'garant', 'moto', 'documents', 'contrat'];
        if ($canViewHistory) {
            $allowedTabs[] = 'historique';
        }

        return view('admin.dossiers.show', [
            'dossier' => $dossier,
            'activeTab' => in_array($activeTab, $allowedTabs, true) ? $activeTab : 'informations',
            'contractTypes' => $contractTypes,
            'availableElectricMotos' => $availableElectricMotos,
            'missingDocuments' => $this->onboarding->missingDocuments($dossier),
            'firstPayingDay' => $dossier->date_debut ? $this->calendar->firstPayingDayFrom($dossier->date_debut) : null,
            'hasPayments' => $dossier->hasPayments(),
            'auditLogs' => $auditLogs,
            'presentedAuditLogs' => $presentedAuditLogs,
        ]);
    }

    /**
     * Unified chronological timeline for a dossier (actions, reviews, document events & workflow).
     */
    public function timeline(Request $request, Dossier $dossier): View
    {
        Gate::authorize('view', $dossier);

        $dossier->load(['client', 'motoThermiq', 'motoElectrique', 'avis.user', 'documents']);

        $documentIds = $dossier->documents->pluck('id')->all();

        $activities = Activity::query()
            ->with(['causer'])
            ->where(function ($query) use ($dossier, $documentIds): void {
                $query->where(fn ($q) => $q->where('subject_type', Dossier::class)->where('subject_id', $dossier->id));
                if ($dossier->client_id) {
                    $query->orWhere(fn ($q) => $q->where('subject_type', Client::class)->where('subject_id', $dossier->client_id));
                }
                if ($documentIds !== []) {
                    $query->orWhere(fn ($q) => $q->where('subject_type', Document::class)->whereIn('subject_id', $documentIds));
                }
            })
            ->latest('id')
            ->limit(150)
            ->get();

        $userNames = SorocCache::userNames();
        $contractTypeNames = SorocCache::contractTypeNames();

        $timelineEvents = collect();

        foreach ($activities as $activity) {
            $presented = AuditPresenter::present($activity, $userNames, $contractTypeNames);
            $timelineEvents->push([
                'timestamp' => $activity->created_at,
                'kind' => $activity->log_name ?? 'audit',
                'title' => $presented['event_label'] ?? ucfirst((string) $activity->event),
                'description' => $activity->description,
                'author' => $activity->causer?->name ?? 'Système',
                'details' => $presented['changes'] ?? [],
            ]);
        }

        foreach ($dossier->avis as $avis) {
            $timelineEvents->push([
                'timestamp' => $avis->created_at,
                'kind' => 'avis',
                'title' => 'Avis '.$avis->etape->label(),
                'description' => $avis->contenu,
                'author' => $avis->user?->name ?? 'Agent',
                'details' => array_filter([
                    $avis->note !== null ? ['label' => 'Note', 'old' => '—', 'new' => "{$avis->note}/5"] : null,
                    $avis->distance_ecart_metres !== null ? ['label' => 'Écart GPS', 'old' => '—', 'new' => "{$avis->distance_ecart_metres} m"] : null,
                ]),
            ]);
        }

        $timeline = $timelineEvents
            ->sortByDesc(fn ($e) => $e['timestamp']?->getTimestamp() ?? 0)
            ->values();

        return view('admin.dossiers.timeline', [
            'dossier' => $dossier,
            'timeline' => $timeline,
        ]);
    }

    /**
     * Update client details from the tabbed fiche client using identical Step 2 validation.
     */
    public function updateClient(Step2ClientRequest $request, Dossier $dossier): RedirectResponse
    {
        Gate::authorize('update', $dossier);

        $this->onboarding->saveStep2(
            $dossier,
            $request->validated(),
            [
                'cip_recto' => $request->file('cip_recto'),
                'photo_client' => $request->file('photo_client'),
                'droit_taxi' => $request->file('droit_taxi'),
            ],
            $request->user()
        );

        return redirect()
            ->route('admin.dossiers.show', ['dossier' => $dossier, 'tab' => 'informations'])
            ->with('success', 'Informations du client mises à jour.');
    }

    /**
     * Update guarantor details from the tabbed fiche client using identical Step 3 validation.
     */
    public function updateGarant(Step3GarantRequest $request, Dossier $dossier): RedirectResponse
    {
        Gate::authorize('update', $dossier);

        $this->onboarding->saveStep3(
            $dossier,
            $request->validated(),
            [
                'cip_garant' => $request->file('cip_garant'),
                'photo_garant' => $request->file('photo_garant'),
            ],
            $request->user()
        );

        return redirect()
            ->route('admin.dossiers.show', ['dossier' => $dossier, 'tab' => 'garant'])
            ->with('success', 'Informations du garant mises à jour.');
    }

    /**
     * Update thermique motorcycle details from the tabbed fiche client using identical Step 4 validation.
     */
    public function updateMoto(Step4MotoRequest $request, Dossier $dossier): RedirectResponse
    {
        Gate::authorize('update', $dossier);

        $this->onboarding->saveStep4(
            $dossier,
            $request->validated(),
            [
                'carte_grise' => $request->file('carte_grise'),
                'photo_moto_thermiq' => $request->file('photo_moto_thermiq'),
                'convention_vente' => $request->file('convention_vente'),
                'cip_ancien_proprietaire' => $request->file('cip_ancien_proprietaire'),
            ],
            $request->user()
        );

        return redirect()
            ->route('admin.dossiers.show', ['dossier' => $dossier, 'tab' => 'moto'])
            ->with('success', 'Informations de la moto thermique mises à jour.');
    }

    /**
     * Update contract parameters & start date (start date locked once payments exist).
     */
    public function updateContract(Step5ContractRequest $request, Dossier $dossier): RedirectResponse
    {
        Gate::authorize('update', $dossier);

        $validated = $request->validated();
        $currentStart = $dossier->date_debut?->toDateString();

        if ($currentStart !== null && $currentStart !== $validated['date_debut'] && $dossier->hasPayments()) {
            return redirect()
                ->route('admin.dossiers.show', ['dossier' => $dossier, 'tab' => 'contrat'])
                ->with('error', 'La date de début ne peut plus être modifiée car des paiements ont déjà été enregistrés.');
        }

        $this->onboarding->saveStep5($dossier, $validated);

        return redirect()
            ->route('admin.dossiers.show', ['dossier' => $dossier, 'tab' => 'contrat'])
            ->with('success', 'Informations du contrat mises à jour.');
    }

    /**
     * Stream a legacy private carte grise image securely to authorized staff.
     */
    public function carteGrise(Dossier $dossier, int $index): StreamedResponse
    {
        $dossier->loadMissing('motoThermiq');
        $images = $dossier->motoThermiq?->carte_grise_images ?? [];

        if (! isset($images[$index]) || ! Storage::disk('local')->exists($images[$index])) {
            abort(404);
        }

        $path = $images[$index];
        $mime = Storage::disk('local')->mimeType($path) ?: 'application/octet-stream';

        return response()->stream(
            function () use ($path): void {
                $stream = Storage::disk('local')->readStream($path);
                if (! is_resource($stream)) {
                    return;
                }

                try {
                    while (! feof($stream)) {
                        echo fread($stream, 8192);
                        flush();
                    }
                } finally {
                    fclose($stream);
                }
            },
            200,
            [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline',
                'X-Content-Type-Options' => 'nosniff',
                'X-Accel-Buffering' => 'no',
                'Cache-Control' => 'private, max-age=3600',
            ]
        );
    }

    /**
     * Validate the dossier and record the action in ActivityLog.
     */
    public function valider(Request $request, Dossier $dossier): RedirectResponse
    {
        if ($dossier->statut === DossierStatut::Valide) {
            return back()->with('error', "Le dossier {$dossier->numero} est déjà validé.");
        }

        $this->updateStatus($request, $dossier, DossierStatut::Valide, null);

        return redirect()
            ->route('admin.dossiers.show', $dossier)
            ->with('success', "Le dossier {$dossier->numero} a été validé avec succès.");
    }

    /**
     * Reject the dossier with a mandatory reason and record the action in ActivityLog.
     */
    public function refuser(Request $request, Dossier $dossier): RedirectResponse
    {
        $validated = $request->validate([
            'motif_refus' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'motif_refus.required' => 'Veuillez indiquer le motif du refus.',
            'motif_refus.min' => 'Le motif du refus doit contenir au moins 5 caractères.',
        ]);

        if ($dossier->statut === DossierStatut::Valide) {
            return back()->with('error', "Le dossier {$dossier->numero} est déjà validé et ne peut plus être refusé.");
        }

        if ($dossier->statut === DossierStatut::Refuse) {
            return back()->with('error', "Le dossier {$dossier->numero} est déjà refusé.");
        }

        $this->updateStatus($request, $dossier, DossierStatut::Refuse, $validated['motif_refus']);

        return redirect()
            ->route('admin.dossiers.show', $dossier)
            ->with('success', "Le dossier {$dossier->numero} a été refusé.");
    }

    /**
     * Change dossier status among brouillon, soumis, valide, refuse (mandatory reason for refuse).
     */
    public function changeStatus(Request $request, Dossier $dossier): RedirectResponse
    {
        $validated = $request->validate([
            'statut' => ['required', Rule::enum(DossierStatut::class)],
            'motif_refus' => [
                Rule::requiredIf($request->input('statut') === DossierStatut::Refuse->value),
                'nullable',
                'string',
                'min:5',
                'max:1000',
            ],
        ], [
            'motif_refus.required' => 'Le motif est obligatoire lors du passage au statut Refusé.',
        ]);

        $newStatus = DossierStatut::from($validated['statut']);
        $motif = $newStatus === DossierStatut::Refuse ? $validated['motif_refus'] : null;

        $this->updateStatus($request, $dossier, $newStatus, $motif);

        return redirect()
            ->route('admin.dossiers.show', $dossier)
            ->with('success', "Statut du dossier {$dossier->numero} mis à jour : {$newStatus->label()}.");
    }

    /**
     * Soft-delete (archive) a dossier with a mandatory reason (never permanent deletion).
     */
    public function archive(Request $request, Dossier $dossier): RedirectResponse
    {
        $validated = $request->validate([
            'motif_archivage' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'motif_archivage.required' => 'Veuillez saisir le motif d\'archivage.',
            'motif_archivage.min' => 'Le motif d\'archivage doit contenir au moins 5 caractères.',
        ]);

        DB::transaction(function () use ($request, $dossier, $validated): void {
            $dossier->update([
                'motif_archivage' => $validated['motif_archivage'],
                'archive_par' => $request->user()->id,
            ]);

            $dossier->delete();
        });

        return redirect()
            ->route('admin.dossiers.index')
            ->with('success', "Le dossier {$dossier->numero} a été archivé.");
    }

    private function updateStatus(
        Request $request,
        Dossier $dossier,
        DossierStatut $statut,
        ?string $motifRefus
    ): void {
        DB::transaction(function () use ($request, $dossier, $statut, $motifRefus): void {
            $attributes = [
                'statut' => $statut,
                'motif_refus' => $motifRefus,
            ];

            if (in_array($statut, [DossierStatut::Valide, DossierStatut::Refuse], true)) {
                $attributes['valide_at'] = now();
                $attributes['valide_par'] = $request->user()->id;
            } elseif ($statut === DossierStatut::Soumis && $dossier->soumis_at === null) {
                $attributes['soumis_at'] = now();
            }

            $dossier->update($attributes);
        });
    }
}
