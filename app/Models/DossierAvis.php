<?php

namespace App\Models;

use App\Enums\DossierEtapeAvis;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DossierAvis extends Model
{
    use Auditable;

    protected $table = 'dossier_avis';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'dossier_id',
        'user_id',
        'etape',
        'role_name',
        'decision',
        'contenu',
        'checklist',
        'note',
        'gps_visite_lat',
        'gps_visite_lng',
        'gps_visite_precision_metres',
        'gps_visite_captured_at',
        'distance_ecart_metres',
        'commentaire_ecart',
        'sync_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'etape' => DossierEtapeAvis::class,
            'checklist' => 'array',
            'note' => 'integer',
            'gps_visite_lat' => 'float',
            'gps_visite_lng' => 'float',
            'gps_visite_precision_metres' => 'integer',
            'gps_visite_captured_at' => 'datetime',
            'distance_ecart_metres' => 'integer',
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function auditAttributes(): array
    {
        return [
            'dossier_id',
            'etape',
            'role_name',
            'decision',
            'contenu',
        ];
    }

    public function dossier(): BelongsTo
    {
        return $this->belongsTo(Dossier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
