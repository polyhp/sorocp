<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AuditQueriesCommand extends Command
{
    protected $signature = 'soroc:audit-queries {--strict : Retourner un code erreur si un scan complet bloquant est détecté}';

    protected $description = 'Exécute EXPLAIN sur les requêtes critiques SOROC-P et vérifie l\'utilisation des index MySQL.';

    public function handle(): int
    {
        $driver = DB::connection()->getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            $this->warn("Audit EXPLAIN ignoré (pilote {$driver}).");

            return self::SUCCESS;
        }

        $slaCutoff = now()->subDays((int) config('soroc.sla_pending_days', 3))->toDateTimeString();

        $queries = [
            'Dashboard SLA overdue' => [
                'sql' => "SELECT id, numero, statut, updated_at FROM dossiers WHERE deleted_at IS NULL AND statut IN ('brouillon','soumis','valide','retrait_fait') AND updated_at <= ? ORDER BY updated_at LIMIT 10",
                'bindings' => [$slaCutoff],
            ],
            'Validation queue' => [
                'sql' => "SELECT id, numero, soumis_at FROM dossiers WHERE deleted_at IS NULL AND statut = 'soumis' ORDER BY soumis_at DESC, id DESC LIMIT 15",
                'bindings' => [],
            ],
            'Retrait queue' => [
                'sql' => "SELECT id, numero, valide_at FROM dossiers WHERE deleted_at IS NULL AND statut = 'valide' AND retrait_at IS NULL ORDER BY valide_at DESC, id DESC LIMIT 15",
                'bindings' => [],
            ],
            'Livraison stock libres' => [
                'sql' => "SELECT id, modele, numero_chassis FROM motos_electriques WHERE deleted_at IS NULL AND statut = 'disponible' ORDER BY modele, id LIMIT 10",
                'bindings' => [],
            ],
            'Documents actifs dossier' => [
                'sql' => 'SELECT id, type, format FROM documents WHERE dossier_id = 1 AND est_archive = 0',
                'bindings' => [],
            ],
            'Notifications non lues SSE' => [
                'sql' => "SELECT id, type, created_at FROM notifications WHERE notifiable_type = 'App\\\\Models\\\\User' AND notifiable_id = 1 AND read_at IS NULL ORDER BY created_at DESC LIMIT 8",
                'bindings' => [],
            ],
        ];

        $rows = [];
        $hasIssues = false;

        foreach ($queries as $name => $spec) {
            $explain = DB::select('EXPLAIN '.$spec['sql'], $spec['bindings']);
            $first = (array) ($explain[0] ?? []);
            $scanType = (string) ($first['type'] ?? 'N/A');
            $chosenKey = (string) ($first['key'] ?? 'NONE');
            $possibleKeys = (string) ($first['possible_keys'] ?? 'NONE');
            $estRows = (string) ($first['rows'] ?? '?');

            if ($chosenKey === '' || $chosenKey === 'NONE') {
                $hasIssues = true;
            }

            $rows[] = [$name, $scanType, $chosenKey ?: 'NONE', $possibleKeys ?: 'NONE', $estRows];
        }

        $this->table(['Requête', 'Type scan', 'Index utilisé', 'Index possibles', 'Lignes est.'], $rows);

        if ($hasIssues && $this->option('strict')) {
            $this->error('Au moins une requête n\'utilise aucun index.');

            return self::FAILURE;
        }

        $this->info('Audit SQL terminé.');

        return self::SUCCESS;
    }
}
