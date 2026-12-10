<?php

namespace App\Services;

use App\Enums\DossierEtapeAvis;
use App\Enums\DossierStatut;
use App\Models\Dossier;
use App\Models\DossierAvis;
use App\Models\MotoElectrique;
use App\Models\MotoThermiq;
use App\Models\User;
use App\Queries\DossierFilterQuery;
use Illuminate\Http\Request;

class FilteredExportService
{
    public const DOMAINS = [
        'clients' => 'Liste des Clients',
        'motos' => 'Motos (Thermiq & Électriques)',
        'dossiers' => 'Dossiers de leasing',
        'avis' => 'Avis des étapes (Accueil à Livraison)',
        'livraisons' => 'Livraisons motos électriques',
    ];

    public function __construct(
        private readonly PdfDocumentService $pdfService,
        private readonly XlsxExportService $xlsxService,
    ) {}

    /**
     * Build export payload (title, headers, rows, filterSummary) for any of the 5 supported domains.
     *
     * @param  array<string, mixed>  $filters
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string|int>>, filterSummary: string}
     */
    public function buildDataset(string $domain, array $filters, User $user): array
    {
        $request = new Request($filters);
        $agentId = isset($filters['agent_id']) && is_numeric($filters['agent_id']) ? (int) $filters['agent_id'] : null;
        $modele = trim((string) ($filters['modele'] ?? ''));
        $dateDebut = trim((string) ($filters['date_debut'] ?? ''));
        $dateFin = trim((string) ($filters['date_fin'] ?? ''));
        $statut = trim((string) ($filters['statut'] ?? ''));
        $commune = trim((string) ($filters['commune'] ?? ''));
        $search = trim((string) ($filters['search'] ?? ''));

        $baseDossiersQuery = fn () => DossierFilterQuery::build($request, $user)
            ->when($agentId && $agentId > 0, fn ($q) => $q->where('agent_id', $agentId))
            ->when($modele !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->whereHas('motoThermiq', fn ($m) => $m->where('modele', 'like', "%{$modele}%"))
                ->orWhereHas('motoElectrique', fn ($e) => $e->where('modele', 'like', "%{$modele}%"))));

        $filterSummary = $this->summarizeFilters($filters);

        return match ($domain) {
            'clients' => $this->buildClientsDataset($baseDossiersQuery(), $filterSummary),
            'motos' => $this->buildMotosDataset($baseDossiersQuery(), $search, $modele, $statut, $filterSummary),
            'avis' => $this->buildAvisDataset($baseDossiersQuery(), $dateDebut, $dateFin, $agentId, $filterSummary),
            'livraisons' => $this->buildLivraisonsDataset($baseDossiersQuery(), $filterSummary),
            default => $this->buildDossiersDataset($baseDossiersQuery(), $filterSummary),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function renderBinary(string $domain, string $format, array $filters, User $user): array
    {
        $dataset = $this->buildDataset($domain, $filters, $user);

        if ($format === 'xlsx') {
            $binary = $this->xlsxService->build($dataset['title'], $dataset['headers'], $dataset['rows']);

            return [
                'binary' => $binary,
                'row_count' => count($dataset['rows']),
                'ext' => 'xlsx',
            ];
        }

        $binary = $this->pdfService->renderFilteredListPdf('pdf.exports.generic-table', $dataset);

        return [
            'binary' => $binary,
            'row_count' => count($dataset['rows']),
            'ext' => 'pdf',
        ];
    }

    private function buildClientsDataset($query, string $filterSummary): array
    {
        $dossiers = $query->with(['client.localisation', 'agent'])->latest('id')->limit(500)->get();

        $rows = $dossiers->filter(fn (Dossier $d): bool => $d->client !== null)
            ->map(fn (Dossier $d): array => [
                $d->client->nom_complet,
                $d->client->telephone,
                $d->client->numero_droit_taxi ?? '—',
                $d->client->localisation?->commune ?? '—',
                $d->client->localisation?->quartier ?? '—',
                $d->numero,
                $d->statut->shortLabel(),
                $d->created_at?->format('d/m/Y') ?? '—',
            ])
            ->values()
            ->all();

        return [
            'title' => 'Export Clients SOROC-P',
            'headers' => ['Client', 'Téléphone', 'Droit taxi', 'Commune', 'Quartier', 'N° Dossier', 'Statut', 'Créé le'],
            'rows' => $rows,
            'filterSummary' => $filterSummary,
        ];
    }

    private function buildDossiersDataset($query, string $filterSummary): array
    {
        $dossiers = $query->with(['client', 'motoThermiq', 'motoElectrique', 'contractType', 'agent'])->latest('id')->limit(500)->get();

        $rows = $dossiers->map(fn (Dossier $d): array => [
            $d->numero,
            $d->numero_contrat ?? '—',
            $d->client?->nom_complet ?? '—',
            $d->client?->telephone ?? '—',
            $d->motoThermiq?->immatriculation ?? '—',
            $d->motoElectrique?->numero_chassis ?? '—',
            $d->contractType?->libelle ?? '—',
            $d->statut->shortLabel(),
            $d->agent?->name ?? '—',
            $d->created_at?->format('d/m/Y') ?? '—',
        ])->all();

        return [
            'title' => 'Export Dossiers SOROC-P',
            'headers' => ['N° Dossier', 'N° Contrat', 'Client', 'Téléphone', 'Plaque Thermiq', 'Châssis Élec.', 'Formule', 'Statut', 'Agent Accueil', 'Date'],
            'rows' => $rows,
            'filterSummary' => $filterSummary,
        ];
    }

    private function buildMotosDataset($dossiersQuery, string $search, string $modele, string $statut, string $filterSummary): array
    {
        $thermiq = MotoThermiq::query()
            ->with(['client', 'dossier'])
            ->whereHas('dossier', fn ($q) => $q->whereIn('id', (clone $dossiersQuery)->select('id')))
            ->latest('id')
            ->limit(250)
            ->get()
            ->map(fn (MotoThermiq $m): array => [
                'Thermiq Client',
                $m->modele,
                $m->immatriculation,
                $m->numero_chassis,
                $m->dossier?->statut?->shortLabel() ?? '—',
                $m->client?->nom_complet ?? '—',
                $m->created_at?->format('d/m/Y') ?? '—',
            ]);

        $elec = MotoElectrique::query()
            ->with(['dossier.client'])
            ->search($search)
            ->when($modele !== '', fn ($q) => $q->where('modele', 'like', "%{$modele}%"))
            ->latest('id')
            ->limit(250)
            ->get()
            ->map(fn (MotoElectrique $e): array => [
                'Électrique Stock',
                trim($e->marque.' '.$e->modele),
                $e->immatriculation ?? '—',
                $e->numero_chassis,
                $e->statut->label(),
                $e->dossier?->client?->nom_complet ?? 'En stock',
                $e->created_at?->format('d/m/Y') ?? '—',
            ]);

        return [
            'title' => 'Export Parc Motos (Thermiq & Électriques)',
            'headers' => ['Type', 'Modèle', 'Plaque', 'N° Châssis', 'Statut', 'Client / Affectation', 'Date'],
            'rows' => $thermiq->concat($elec)->values()->all(),
            'filterSummary' => $filterSummary,
        ];
    }

    private function buildAvisDataset($dossiersQuery, string $dateDebut, string $dateFin, ?int $agentId, string $filterSummary): array
    {
        $avis = DossierAvis::query()
            ->with(['dossier.client', 'user'])
            ->whereIn('dossier_id', (clone $dossiersQuery)->select('id'))
            ->when($dateDebut !== '', fn ($q) => $q->whereDate('created_at', '>=', $dateDebut))
            ->when($dateFin !== '', fn ($q) => $q->whereDate('created_at', '<=', $dateFin))
            ->when($agentId && $agentId > 0, fn ($q) => $q->where('user_id', $agentId))
            ->latest('id')
            ->limit(500)
            ->get();

        $rows = $avis->map(fn (DossierAvis $a): array => [
            $a->dossier?->numero ?? '—',
            $a->dossier?->client?->nom_complet ?? '—',
            $a->etape instanceof DossierEtapeAvis ? $a->etape->label() : (string) $a->etape,
            $a->decision ?? '—',
            $a->note !== null ? "{$a->note}/5" : '—',
            $a->distance_ecart_metres !== null ? "{$a->distance_ecart_metres} m" : '—',
            $a->user?->name ?? '—',
            $a->contenu,
            $a->created_at?->format('d/m/Y H:i') ?? '—',
        ])->all();

        return [
            'title' => 'Export Avis des Étapes SOROC-P',
            'headers' => ['Dossier', 'Client', 'Étape', 'Décision', 'Note', 'Écart GPS', 'Auteur', 'Commentaire', 'Date'],
            'rows' => $rows,
            'filterSummary' => $filterSummary,
        ];
    }

    private function buildLivraisonsDataset($dossiersQuery, string $filterSummary): array
    {
        $dossiers = $dossiersQuery
            ->whereIn('statut', [DossierStatut::Livre->value, DossierStatut::Cloture->value])
            ->with(['client', 'motoElectrique', 'livraisonAgent'])
            ->latest('livre_at')
            ->limit(500)
            ->get();

        $rows = $dossiers->map(fn (Dossier $d): array => [
            $d->numero,
            $d->numero_contrat ?? '—',
            $d->client?->nom_complet ?? '—',
            $d->client?->telephone ?? '—',
            $d->motoElectrique ? trim($d->motoElectrique->marque.' '.$d->motoElectrique->modele) : '—',
            $d->motoElectrique?->numero_chassis ?? '—',
            $d->motoElectrique?->immatriculation ?? '—',
            $d->livraisonAgent?->name ?? '—',
            $d->livre_at?->format('d/m/Y H:i') ?? '—',
        ])->all();

        return [
            'title' => 'Export Livraisons Motos Électriques SOROC-P',
            'headers' => ['N° Dossier', 'N° Contrat', 'Client', 'Téléphone', 'Modèle Élec.', 'Châssis Élec.', 'Plaque Élec.', 'Agent Livraison', 'Livré le'],
            'rows' => $rows,
            'filterSummary' => $filterSummary,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function summarizeFilters(array $filters): string
    {
        $parts = [];
        foreach (['statut' => 'Statut', 'commune' => 'Commune', 'modele' => 'Modèle', 'date_debut' => 'Du', 'date_fin' => 'Au', 'search' => 'Recherche'] as $key => $label) {
            $val = trim((string) ($filters[$key] ?? ''));
            if ($val !== '') {
                $parts[] = "{$label} : {$val}";
            }
        }

        return $parts !== [] ? implode(' | ', $parts) : 'Aucun filtre restrictif (toutes données autorisées)';
    }
}
