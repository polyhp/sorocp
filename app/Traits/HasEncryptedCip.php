<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;

trait HasEncryptedCip
{
    /**
     * Boot automatic HMAC-SHA256 fingerprint calculation when the CIP value changes.
     */
    protected static function bootHasEncryptedCip(): void
    {
        static::saving(function (Model $model): void {
            if ($model->isDirty('cip')) {
                $rawCip = (string) ($model->getAttribute('cip') ?? '');
                $model->setAttribute('cip_hash', $rawCip !== '' ? static::hashCip($rawCip) : null);
            }
        });
    }

    /**
     * Compute a deterministic HMAC-SHA256 fingerprint for exact matching & uniqueness checks.
     */
    public static function hashCip(string $cip): string
    {
        $normalized = mb_strtoupper(trim($cip));

        return hash_hmac('sha256', $normalized, (string) config('app.key'));
    }
}
