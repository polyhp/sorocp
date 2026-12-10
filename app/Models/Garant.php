<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HasEncryptedCip;
use Database\Factories\GarantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Garant extends Model
{
    /** @use HasFactory<GarantFactory> */
    use Auditable, HasEncryptedCip, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'client_id',
        'nom',
        'prenom',
        'date_naissance',
        'telephone',
        'adresse',
        'lieu_travail',
        'meme_adresse_client',
        'lien_avec_client',
        'profession',
        'cip',
        'cip_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_naissance' => 'date',
            'meme_adresse_client' => 'boolean',
            'cip' => 'encrypted',
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function auditAttributes(): array
    {
        return ['client_id', 'nom', 'prenom', 'date_naissance', 'telephone', 'adresse', 'lieu_travail', 'meme_adresse_client', 'lien_avec_client', 'profession', 'cip'];
    }

    /**
     * Get the client backed by this guarantor.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Get the dossiers linked to this guarantor.
     */
    public function dossiers(): HasMany
    {
        return $this->hasMany(Dossier::class);
    }

    /**
     * Get the guarantor's GPS and landmark location.
     */
    public function localisation(): MorphOne
    {
        return $this->morphOne(Localisation::class, 'localisable')->latestOfMany('id');
    }

    /**
     * Return the guarantor's full display name.
     */
    public function getNomCompletAttribute(): string
    {
        return trim("{$this->prenom} {$this->nom}");
    }
}
