<?php

namespace App\Services;

use App\Models\Dossier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PaymentStatusService
{
    /**
     * Check whether any payment records exist for the given dossier.
     */
    public function hasPayments(Dossier $dossier): bool
    {
        if (! Schema::hasTable('paiements')) {
            return false;
        }

        return DB::table('paiements')
            ->where('dossier_id', $dossier->id)
            ->exists();
    }
}
