<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractTypePriceHistory extends Model
{
    use Auditable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'contract_type_id',
        'ancien_prix_journalier',
        'nouveau_prix_journalier',
        'date_effet',
        'modifie_par',
        'commentaire',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ancien_prix_journalier' => 'integer',
            'nouveau_prix_journalier' => 'integer',
            'date_effet' => 'date',
        ];
    }

    public function contractType(): BelongsTo
    {
        return $this->belongsTo(ContractType::class);
    }

    public function modificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifie_par');
    }
}
