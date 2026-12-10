<?php

namespace App\Jobs;

use App\Models\Dossier;
use App\Models\User;
use App\Services\PdfMergeService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Throwable;

class MergeDossierPdfsJob implements ShouldQueue
{
    use Queueable;

    public const CACHE_PREFIX = 'soroc:secretariat:merge:';

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(
        public readonly string $mergeToken,
        public readonly int $dossierId,
        public readonly ?int $actorId = null,
    ) {}

    public function handle(PdfMergeService $mergeService): void
    {
        $dossier = Dossier::withoutRoleScope()
            ->with(['client', 'motoThermiq', 'motoElectrique', 'contractType', 'activeDocuments'])
            ->find($this->dossierId);

        if (! $dossier) {
            self::putState($this->mergeToken, [
                'status' => 'failed',
                'message' => 'Dossier introuvable.',
            ]);

            return;
        }

        $merged = $mergeService->mergeDossier($dossier);
        $actor = $this->actorId ? User::query()->find($this->actorId) : null;

        activity('documents')
            ->causedBy($actor)
            ->performedOn($dossier)
            ->event('full_dossier_merged')
            ->withProperties([
                'dossier_id' => $dossier->id,
                'dossier_numero' => $dossier->numero,
                'documents_count' => $merged['documents_count'],
                'taille_octets' => $merged['size'],
            ])
            ->log("Fusion PDF du dossier complet {$dossier->numero} pour impression ({$merged['documents_count']} pièces)");

        self::putState($this->mergeToken, [
            'status' => 'ready',
            'dossier_id' => $dossier->id,
            'path' => $merged['path'],
            'filename' => $merged['filename'],
            'size' => $merged['size'],
            'documents_count' => $merged['documents_count'],
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        self::putState($this->mergeToken, [
            'status' => 'failed',
            'message' => 'Erreur lors de la fusion PDF du dossier complet.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $state
     */
    public static function putState(string $token, array $state): void
    {
        Cache::put(self::CACHE_PREFIX.$token, $state, now()->addHours(2));
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function getState(string $token): ?array
    {
        $state = Cache::get(self::CACHE_PREFIX.$token);

        return is_array($state) ? $state : null;
    }
}
