<?php

namespace App\Http\Controllers;

use App\Enums\DocumentType;
use App\Models\Dossier;
use Illuminate\View\View;

class ContractVerificationController extends Controller
{
    /**
     * Public authenticity check endpoint targeted by contract PDF QR codes.
     */
    public function show(string $token): View
    {
        $dossier = Dossier::withoutRoleScope()
            ->with([
                'client',
                'motoThermiq',
                'contractType',
                'validateur',
                'activeDocuments' => fn ($q) => $q->where('type', DocumentType::ContratLeasing->value)->latest('id'),
            ])
            ->where('contrat_verification_token', $token)
            ->firstOrFail();

        $contratDoc = $dossier->activeDocuments->first();

        return view('contracts.verify', [
            'dossier' => $dossier,
            'contratDoc' => $contratDoc,
        ]);
    }
}
