<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeneratedExport extends Model
{
    protected $fillable = [
        'user_id',
        'domain',
        'format',
        'status',
        'file_path',
        'filename',
        'row_count',
        'filters',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'row_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
