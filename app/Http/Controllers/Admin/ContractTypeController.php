<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContractType;
use App\Models\ContractTypePriceHistory;
use App\Support\SorocCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ContractTypeController extends Controller
{
    /**
     * Display the 3 contract types (9, 12, 15 months) and their tariff history.
     */
    public function index(): View
    {
        $contractTypes = ContractType::query()
            ->with(['priceHistories.modificateur'])
            ->orderBy('duree_mois')
            ->get();

        return view('admin.parametres.types-contrat', [
            'contractTypes' => $contractTypes,
        ]);
    }

    /**
     * Update daily price / paying days for a contract type and record an effective-dated history entry.
     */
    public function updatePrice(Request $request, ContractType $contractType): RedirectResponse
    {
        $validated = $request->validate([
            'nouveau_prix_journalier' => ['required', 'integer', 'min:100', 'max:500000'],
            'jours_payants' => ['required', 'integer', 'min:1', 'max:1000'],
            'date_effet' => ['required', 'date'],
            'commentaire' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($contractType, $validated, $request): void {
            $ancienPrix = $contractType->prix_journalier_actuel;

            ContractTypePriceHistory::create([
                'contract_type_id' => $contractType->id,
                'ancien_prix_journalier' => $ancienPrix,
                'nouveau_prix_journalier' => (int) $validated['nouveau_prix_journalier'],
                'date_effet' => $validated['date_effet'],
                'modifie_par' => $request->user()?->id,
                'commentaire' => $validated['commentaire'] ?? null,
            ]);

            $contractType->update([
                'prix_journalier_actuel' => (int) $validated['nouveau_prix_journalier'],
                'jours_payants' => (int) $validated['jours_payants'],
            ]);
        });

        SorocCache::forgetContractTypes();

        return redirect()
            ->route('admin.parametres.types-contrat')
            ->with('success', "Le tarif de {$contractType->libelle} a été mis à jour.");
    }
}
