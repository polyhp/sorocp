<?php

namespace App\Models;

use App\Enums\DocumentType;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    use Auditable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'dossier_id',
        'type',
        'chemin_prive',
        'nom_original',
        'format',
        'taille_octets',
        'version',
        'sha256',
        'verification_token',
        'est_conforme',
        'commentaire',
        'verifie_par',
        'verifie_at',
        'est_archive',
        'archived_at',
        'remplace_document_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'taille_octets' => 'integer',
            'version' => 'integer',
            'est_conforme' => 'boolean',
            'verifie_at' => 'datetime',
            'est_archive' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    public function dossier(): BelongsTo
    {
        return $this->belongsTo(Dossier::class);
    }

    public function verificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifie_par');
    }

    public function documentRemplace(): BelongsTo
    {
        return $this->belongsTo(self::class, 'remplace_document_id');
    }
}
