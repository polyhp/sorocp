<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HasEncryptedCip;
use Carbon\Carbon;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use Auditable, HasEncryptedCip, HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nom',
        'prenom',
        'date_naissance',
        'telephone',
        'adresse',
        'cip',
        'cip_hash',
        'numero_droit_taxi',
        'date_expiration_droit_taxi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_naissance' => 'date',
            'date_expiration_droit_taxi' => 'date',
            'cip' => 'encrypted',
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function auditAttributes(): array
    {
        return ['nom', 'prenom', 'date_naissance', 'telephone', 'adresse', 'cip', 'numero_droit_taxi', 'date_expiration_droit_taxi'];
    }

    /**
     * Get the dossiers submitted by this client.
     */
    public function dossiers(): HasMany
    {
        return $this->hasMany(Dossier::class);
    }

    /**
     * Get the guarantors associated with this client.
     */
    public function garants(): HasMany
    {
        return $this->hasMany(Garant::class);
    }

    /**
     * Get the thermique motorcycles registered by this client.
     */
    public function motosThermiq(): HasMany
    {
        return $this->hasMany(MotoThermiq::class);
    }

    /**
     * Get the client's GPS and landmark location.
     */
    public function localisation(): MorphOne
    {
        return $this->morphOne(Localisation::class, 'localisable')->latestOfMany('id');
    }

    /**
     * Return the client's full display name.
     */
    public function getNomCompletAttribute(): string
    {
        return trim("{$this->prenom} {$this->nom}");
    }

    /**
     * Calculate the client's age in years from date_naissance.
     */
    public function getAgeAttribute(): ?int
    {
        return $this->date_naissance instanceof Carbon
            ? $this->date_naissance->age
            : null;
    }
}
