<?php

namespace App\Notifications;

use App\Enums\DossierStatut;
use App\Models\Dossier;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DossierStatusChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Dossier $dossier,
        public readonly DossierStatut $fromStatut,
        public readonly DossierStatut $toStatut,
        public readonly User $actor,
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
            'statut_avant' => $this->fromStatut->value,
            'statut_apres' => $this->toStatut->value,
            'actor_id' => $this->actor->id,
            'actor_nom' => $this->actor->name,
            'url' => route('admin.dossiers.show', $this->dossier, false),
            'message' => "Dossier {$this->dossier->numero} : {$this->fromStatut->shortLabel()} → {$this->toStatut->shortLabel()} (par {$this->actor->name}).",
        ];
    }
}
