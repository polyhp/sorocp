<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContractType extends Model
{
    use Auditable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'libelle',
        'duree_mois',
        'jours_payants',
        'prix_journalier_actuel',
        'est_actif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duree_mois' => 'integer',
            'jours_payants' => 'integer',
            'prix_journalier_actuel' => 'integer',
            'est_actif' => 'boolean',
        ];
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(ContractTypePriceHistory::class)->latest('date_effet')->latest('id');
    }

    public function dossiers(): HasMany
    {
        return $this->hasMany(Dossier::class);
    }
}
