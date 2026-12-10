<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Document;
use App\Models\Dossier;
use App\Models\Garant;
use App\Models\MotoThermiq;
use App\Models\User;
use App\Support\AuditPresenter;
use App\Support\SorocCache;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class AuditController extends Controller
{
    /**
     * Display the read-only, paginated audit log with filters.
     */
    public function index(Request $request): View|Response
    {
        $userId = $request->integer('user_id');
        $action = $request->string('action')->trim()->toString();
        $objet = $request->string('objet')->trim()->toString();
        $dateDebut = $request->string('date_debut')->trim()->toString();
        $dateFin = $request->string('date_fin')->trim()->toString();

        $activities = Activity::query()
            ->with(['causer', 'subject'])
            ->when($userId > 0, fn ($query) => $query->where('causer_type', User::class)->where('causer_id', $userId))
            ->when($action !== '', fn ($query) => $query->where('event', $action))
            ->when($objet === 'system', fn ($query) => $query->whereNull('subject_type'))
            ->when($objet !== '' && $objet !== 'system', fn ($query) => $query->where('subject_type', $objet))
            ->when($dateDebut !== '', fn ($query) => $query->whereDate('created_at', '>=', $dateDebut))
            ->when($dateFin !== '', fn ($query) => $query->whereDate('created_at', '<=', $dateFin))
            ->orderByDesc('id')
            ->cursorPaginate(20)
            ->withQueryString();

        $users = SorocCache::auditUsers();
        $userNames = SorocCache::userNames();
        $contractTypeNames = SorocCache::contractTypeNames();

        $presentedEntries = $activities->getCollection()->mapWithKeys(
            fn (Activity $activity): array => [$activity->id => AuditPresenter::present($activity, $userNames, $contractTypeNames)]
        )->all();

        $view = view('admin.audit.index', [
            'activities' => $activities,
            'presentedEntries' => $presentedEntries,
            'users' => $users,
            'eventLabels' => $this->eventLabels(),
            'subjectLabels' => $this->subjectLabels(),
            'filters' => [
                'user_id' => $userId > 0 ? (string) $userId : '',
                'action' => $action,
                'objet' => $objet,
                'date_debut' => $dateDebut,
                'date_fin' => $dateFin,
            ],
        ]);

        if ($request->header('X-Live-Fragment') === '1') {
            return response($view->fragment('results'));
        }

        return $view;
    }

    /**
     * @return array<string, string>
     */
    private function eventLabels(): array
    {
        return [
            'login' => 'Connexion',
            'login_failed' => 'Échec de connexion',
            'logout' => 'Déconnexion',
            'created' => 'Création',
            'updated' => 'Modification',
            'deleted' => 'Suppression',
            'permissions_updated' => 'Changement de droits',
            'access_denied' => 'Accès refusé (403)',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function subjectLabels(): array
    {
        return [
            User::class => 'Utilisateur',
            Client::class => 'Client',
            Garant::class => 'Garant',
            MotoThermiq::class => 'Moto thermique',
            Dossier::class => 'Dossier',
            Document::class => 'Document',
            'system' => 'Sécurité / Système',
        ];
    }
}
