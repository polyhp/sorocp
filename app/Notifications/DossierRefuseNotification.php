<?php

namespace App\Notifications;

use App\Models\Dossier;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DossierRefuseNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Dossier $dossier,
        public readonly User $validateur,
        public readonly string $motifRefus,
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
            'motif_refus' => $this->motifRefus,
            'validateur_id' => $this->validateur->id,
            'validateur_nom' => $this->validateur->name,
            'url' => route('admin.dossiers.show', $this->dossier, false),
            'message' => "Dossier {$this->dossier->numero} refusé par {$this->validateur->name} : {$this->motifRefus}",
        ];
    }
}
