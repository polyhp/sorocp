<?php

namespace App\Models;

use App\Traits\Auditable;
use Database\Factories\MotoThermiqFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MotoThermiq extends Model
{
    /** @use HasFactory<MotoThermiqFactory> */
    use Auditable, HasFactory;

    protected $table = 'motos_thermiq';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'client_id',
        'modele',
        'immatriculation',
        'numero_chassis',
        'etat_acquisition',
        'carte_grise_ancien_proprietaire',
        'nom_ancien_proprietaire',
        'carte_grise_images',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'carte_grise_ancien_proprietaire' => 'boolean',
            'carte_grise_images' => 'array',
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function auditAttributes(): array
    {
        return [
            'client_id',
            'modele',
            'immatriculation',
            'numero_chassis',
            'etat_acquisition',
            'carte_grise_ancien_proprietaire',
            'nom_ancien_proprietaire',
        ];
    }

    /**
     * Get the client who owns this thermique motorcycle.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Get the dossier associated with this thermique motorcycle.
     */
    public function dossier(): HasOne
    {
        return $this->hasOne(Dossier::class);
    }

    /**
     * Return a human-readable French label for acquisition state.
     */
    public function etatAcquisitionLabel(): string
    {
        return match ($this->etat_acquisition) {
            'premiere_main' => 'Première main',
            'deuxieme_main' => 'Deuxième main',
            default => (string) $this->etat_acquisition,
        };
    }
}
