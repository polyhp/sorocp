<?php

namespace App\Notifications;

use App\Models\Dossier;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RetraitNonConformeNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Dossier $dossier,
        public readonly User $agentRetrait,
        public readonly string $motif,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'dossier_id' => $this->dossier->id,
            'dossier_numero' => $this->dossier->numero,
            'client_nom' => $this->dossier->client?->nom_complet ?? 'Client',
            'motif' => $this->motif,
            'agent_retrait_id' => $this->agentRetrait->id,
            'agent_retrait_nom' => $this->agentRetrait->name,
            'url' => route('admin.validation.show', $this->dossier, false),
            'message' => "Non-conformité au retrait sur {$this->dossier->numero} signalée par {$this->agentRetrait->name} : {$this->motif}",
        ];
    }
}
