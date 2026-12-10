<?php

namespace App\Models;

use App\Enums\DossierStatut;
use App\Models\Scopes\DossierRoleScope;
use App\Services\PaymentStatusService;
use App\Traits\Auditable;
use Database\Factories\DossierFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Dossier extends Model
{
    /** @use HasFactory<DossierFactory> */
    use Auditable, HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'numero',
        'numero_contrat',
        'contrat_verification_token',
        'contrat_pdf_status',
        'client_id',
        'garant_id',
        'moto_thermiq_id',
        'moto_electrique_id',
        'contract_type_id',
        'prix_journalier_fige',
        'acompte',
        'date_signature',
        'date_debut',
        'date_fin_estimee',
        'possede_moto_thermiq',
        'a_droit_taxi',
        'statut',
        'version',
        'soumis_at',
        'valide_at',
        'valide_par',
        'retrait_at',
        'retrait_par',
        'livre_at',
        'livre_par',
        'cloture_at',
        'cloture_par',
        'agent_id',
        'visite_agent_id',
        'motif_refus',
        'motif_archivage',
        'archive_par',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'prix_journalier_fige' => 'integer',
            'acompte' => 'integer',
            'date_signature' => 'date',
            'date_debut' => 'date',
            'date_fin_estimee' => 'date',
            'possede_moto_thermiq' => 'boolean',
            'a_droit_taxi' => 'boolean',
            'statut' => DossierStatut::class,
            'version' => 'integer',
            'soumis_at' => 'datetime',
            'valide_at' => 'datetime',
            'retrait_at' => 'datetime',
            'livre_at' => 'datetime',
            'cloture_at' => 'datetime',
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function auditAttributes(): array
    {
        return [
            'numero',
            'contract_type_id',
            'prix_journalier_fige',
            'acompte',
            'date_signature',
            'date_debut',
            'date_fin_estimee',
            'statut',
            'soumis_at',
            'valide_at',
            'valide_par',
            'retrait_at',
            'retrait_par',
            'livre_at',
            'livre_par',
            'cloture_at',
            'cloture_par',
            'moto_electrique_id',
            'agent_id',
            'visite_agent_id',
            'motif_refus',
            'motif_archivage',
            'archive_par',
        ];
    }

    /**
     * Determine whether any payments have already been recorded for this dossier/contract.
     */
    public function hasPayments(): bool
    {
        return app(PaymentStatusService::class)->hasPayments($this);
    }

    protected static function booted(): void
    {
        static::addGlobalScope(new DossierRoleScope);

        static::creating(function (self $dossier): void {
            if ($dossier->version === null) {
                $dossier->version = 1;
            }
        });

        static::updating(function (self $dossier): void {
            if (! $dossier->isDirty('version')) {
                $dossier->version = ((int) ($dossier->getOriginal('version') ?? 1)) + 1;
            }
        });
    }

    /**
     * Disable role-scoping explicitly for internal system checks (counts, duplicate detection).
     *
     * @return Builder<Dossier>
     */
    public static function withoutRoleScope(): Builder
    {
        return static::withoutGlobalScope(DossierRoleScope::class);
    }

    /**
     * Keep route model binding able to locate the dossier so DossierPolicy returns explicit 403 Forbidden.
     */
    public function resolveRouteBinding($value, $field = null): ?Model
    {
        return static::withoutRoleScope()
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->first();
    }

    /**
     * Generate the next unique dossier number atomically using sequences + lockForUpdate().
     */
    public static function generateNumero(string $prefixCode = 'DOS', int $padLength = 5): string
    {
        $year = now()->format('Y');
        $prefix = "{$prefixCode}-{$year}-";
        $seqKey = strtolower($prefixCode)."_{$year}";

        // Synchronise si des numéros existent avant la création de la séquence.
        $lastNumero = static::withTrashed()
            ->where('numero', 'like', "{$prefix}%")
            ->orderByDesc('numero')
            ->value('numero');

        if ($lastNumero !== null && str_starts_with($lastNumero, $prefix)) {
            $existingMax = (int) substr($lastNumero, strlen($prefix));
            $seq = Sequence::query()->find($seqKey);
            if (! $seq || (int) $seq->current_value < $existingMax) {
                Sequence::query()->updateOrCreate(
                    ['key' => $seqKey],
                    ['current_value' => $existingMax]
                );
            }
        }

        return Sequence::nextFormatted($seqKey, $prefix, $padLength);
    }

    /**
     * Get the client linked to this dossier.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Get the guarantor linked to this dossier.
     */
    public function garant(): BelongsTo
    {
        return $this->belongsTo(Garant::class);
    }

    /**
     * Get the thermique motorcycle linked to this dossier.
     */
    public function motoThermiq(): BelongsTo
    {
        return $this->belongsTo(MotoThermiq::class);
    }

    /**
     * Get the assigned electric motorcycle.
     */
    public function motoElectrique(): BelongsTo
    {
        return $this->belongsTo(MotoElectrique::class);
    }

    /**
     * Chronological step reviews / avis attached to this dossier.
     */
    public function avis(): HasMany
    {
        return $this->hasMany(DossierAvis::class)->latest('id');
    }

    public function retraitAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'retrait_par');
    }

    public function livraisonAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'livre_par');
    }

    public function clotureAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cloture_par');
    }

    /**
     * Get the selected contract type.
     */
    public function contractType(): BelongsTo
    {
        return $this->belongsTo(ContractType::class);
    }

    /**
     * Compute the frozen total contract amount in FCFA (daily price * paying days).
     */
    protected function montantTotal(): Attribute
    {
        return Attribute::get(function (): int {
            if (! $this->prix_journalier_fige || ! $this->contractType) {
                return 0;
            }

            return (int) $this->prix_journalier_fige * (int) $this->contractType->jours_payants;
        });
    }

    /**
     * Get the admin/staff user who validated or rejected this dossier.
     */
    public function validateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par');
    }

    public function archiveur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archive_par');
    }

    /**
     * Get the staff agent assigned to this dossier.
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    /**
     * Get the field visitor assigned to this dossier.
     */
    public function visiteAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'visite_agent_id');
    }

    /**
     * Get all documents (active and archived) attached to this dossier.
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * Get only active (non-archived) documents attached to this dossier.
     */
    public function activeDocuments(): HasMany
    {
        return $this->hasMany(Document::class)->where('est_archive', false);
    }
}
