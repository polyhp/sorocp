<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Sequence extends Model
{
    protected $table = 'sequences';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'current_value',
    ];

    /**
     * Atomically generate the next formatted unique sequential number using a row lock (`lockForUpdate`).
     */
    public static function nextFormatted(string $sequenceKey, string $prefix, int $padLength = 5): string
    {
        return DB::transaction(function () use ($sequenceKey, $prefix, $padLength): string {
            $seq = static::query()->whereKey($sequenceKey)->lockForUpdate()->first();

            if (! $seq) {
                static::query()->insertOrIgnore([
                    'key' => $sequenceKey,
                    'current_value' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $seq = static::query()->whereKey($sequenceKey)->lockForUpdate()->firstOrFail();
            }

            $next = ((int) $seq->current_value) + 1;
            $seq->update(['current_value' => $next]);

            return sprintf('%s%0'.$padLength.'d', $prefix, $next);
        });
    }
}
