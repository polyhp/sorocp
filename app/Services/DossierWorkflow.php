<?php

namespace App\Services;

use App\Models\Dossier;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class DossierWorkflow
{
    /**
     * Unified workflow dispatcher:
     * validates role + permission + current status + optimistic version inside DB::transaction with lockForUpdate()
     * and writes an immutable Activity audit entry.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function transition(Dossier $dossier, string $action, User $user, array $payload = []): Dossier
    {
        $service = app(DossierWorkflowService::class);
        $expectedVersion = isset($payload['version']) ? (int) $payload['version'] : null;

        return match (strtolower($action)) {
            'soumettre', 'submit_visite' => $service->submitByVisite(
                $dossier,
                $user,
                (string) ($payload['avis'] ?? ''),
                array_merge($payload, ['expected_version' => $expectedVersion])
            ),
            'valider', 'validate' => $service->validateByValidation(
                $dossier,
                $user,
                $payload['avis'] ?? null,
                $expectedVersion
            ),
            'refuser', 'refuse' => $service->refuseByValidation(
                $dossier,
                $user,
                (string) ($payload['motif_refus'] ?? ''),
                $payload['avis'] ?? null
            ),
            'reouvrir', 'reopen' => $service->reopenToBrouillon(
                $dossier,
                $user,
                $payload['avis'] ?? null
            ),
            'retirer', 'retire' => $service->recordRetraitThermiq(
                $dossier,
                $user,
                $payload['avis'] ?? null,
                $payload
            ),
            'livrer', 'deliver' => $service->recordLivraisonElectrique(
                $dossier,
                $user,
                (int) ($payload['moto_electrique_id'] ?? 0),
                $payload['droit_taxi_electrique'],
                $payload['avis'] ?? null,
                $payload
            ),
            'cloturer', 'close' => $service->cloturer(
                $dossier,
                $user,
                $payload['avis'] ?? null
            ),
            default => throw ValidationException::withMessages([
                'action' => "Action de workflow inconnue : {$action}.",
            ]),
        };
    }
}
