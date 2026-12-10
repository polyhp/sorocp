<?php

namespace App\Models;

use App\Enums\MotoElectriqueStatut;
use App\Traits\Auditable;
use Database\Factories\MotoElectriqueFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MotoElectrique extends Model
{
    /** @use HasFactory<MotoElectriqueFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $table = 'motos_electriques';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'marque',
        'modele',
        'numero_chassis',
        'numero_moteur',
        'immatriculation',
        'statut',
        'dossier_id',
        'attribuee_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'statut' => MotoElectriqueStatut::class,
            'attribuee_at' => 'datetime',
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function auditAttributes(): array
    {
        return [
            'marque',
            'modele',
            'numero_chassis',
            'numero_moteur',
            'immatriculation',
            'statut',
            'dossier_id',
            'attribuee_at',
        ];
    }

    public function dossier(): BelongsTo
    {
        return $this->belongsTo(Dossier::class);
    }

    public function scopeDisponibles(Builder $query): Builder
    {
        return $query->where('statut', MotoElectriqueStatut::Disponible->value);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $term = trim($term);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $subQuery) use ($term): void {
            $subQuery
                ->where('modele', 'like', "%{$term}%")
                ->orWhere('marque', 'like', "%{$term}%")
                ->orWhere('numero_chassis', 'like', "%{$term}%")
                ->orWhere('numero_moteur', 'like', "%{$term}%")
                ->orWhere('immatriculation', 'like', "%{$term}%");
        });
    }
}
