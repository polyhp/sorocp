<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MotoElectriqueStatut;
use App\Http\Controllers\Controller;
use App\Models\MotoElectrique;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MotoElectriqueController extends Controller
{
    public function index(Request $request): View|Response
    {
        $search = $request->string('search')->trim()->toString();
        $statut = $request->string('statut')->trim()->toString();
        $modele = $request->string('modele')->trim()->toString();
        $immatriculation = $request->string('immatriculation')->trim()->toString();
        $chassis = $request->string('numero_chassis')->trim()->toString();

        $motos = MotoElectrique::query()
            ->with(['dossier.client'])
            ->search($search)
            ->when($modele !== '', fn ($query) => $query->where('modele', 'like', "%{$modele}%"))
            ->when($immatriculation !== '', fn ($query) => $query->where('immatriculation', 'like', "%{$immatriculation}%"))
            ->when($chassis !== '', fn ($query) => $query->where('numero_chassis', 'like', "%{$chassis}%"))
            ->when(
                MotoElectriqueStatut::tryFrom($statut) !== null,
                fn ($query) => $query->where('statut', $statut)
            )
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $counts = MotoElectrique::query()
            ->selectRaw('statut, COUNT(*) as total')
            ->groupBy('statut')
            ->pluck('total', 'statut')
            ->all();

        $view = view('admin.motos-electriques.index', [
            'motos' => $motos,
            'search' => $search,
            'statutFilter' => $statut,
            'statuts' => MotoElectriqueStatut::cases(),
            'counts' => $counts,
        ]);

        if ($request->header('X-Live-Fragment') === '1') {
            return response($view->fragment('results'));
        }

        return $view;
    }

    /**
     * Live AJAX search for available (free) electric motorcycles during delivery assignment.
     */
    public function availableJson(Request $request): JsonResponse
    {
        $search = $request->string('q')->trim()->toString();

        $motos = MotoElectrique::query()
            ->disponibles()
            ->search($search)
            ->orderBy('modele')
            ->limit(25)
            ->get(['id', 'marque', 'modele', 'numero_chassis', 'numero_moteur', 'immatriculation']);

        return response()->json([
            'data' => $motos,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'marque' => ['required', 'string', 'max:80'],
            'modele' => ['required', 'string', 'max:120'],
            'numero_chassis' => ['required', 'string', 'max:80', 'unique:motos_electriques,numero_chassis'],
            'numero_moteur' => ['nullable', 'string', 'max:80', 'unique:motos_electriques,numero_moteur'],
            'immatriculation' => ['nullable', 'string', 'max:50', 'unique:motos_electriques,immatriculation'],
            'statut' => ['nullable', Rule::in([MotoElectriqueStatut::Disponible->value, MotoElectriqueStatut::Maintenance->value])],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'numero_chassis.unique' => 'Ce numéro de châssis existe déjà dans le parc électrique.',
            'numero_moteur.unique' => 'Ce numéro de moteur existe déjà dans le parc électrique.',
            'immatriculation.unique' => 'Cette immatriculation existe déjà dans le parc électrique.',
        ]);

        $moto = MotoElectrique::create([
            'marque' => strtoupper(trim($validated['marque'])),
            'modele' => trim($validated['modele']),
            'numero_chassis' => strtoupper(trim($validated['numero_chassis'])),
            'numero_moteur' => ! empty($validated['numero_moteur']) ? strtoupper(trim($validated['numero_moteur'])) : null,
            'immatriculation' => ! empty($validated['immatriculation']) ? strtoupper(trim($validated['immatriculation'])) : null,
            'statut' => $validated['statut'] ?? MotoElectriqueStatut::Disponible->value,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('admin.motos-electriques.index')
            ->with('success', "Moto électrique {$moto->numero_chassis} ajoutée au stock.");
    }

    public function update(Request $request, MotoElectrique $motoElectrique): RedirectResponse
    {
        $validated = $request->validate([
            'marque' => ['required', 'string', 'max:80'],
            'modele' => ['required', 'string', 'max:120'],
            'numero_chassis' => ['required', 'string', 'max:80', Rule::unique('motos_electriques', 'numero_chassis')->ignore($motoElectrique->id)],
            'numero_moteur' => ['nullable', 'string', 'max:80', Rule::unique('motos_electriques', 'numero_moteur')->ignore($motoElectrique->id)],
            'immatriculation' => ['nullable', 'string', 'max:50', Rule::unique('motos_electriques', 'immatriculation')->ignore($motoElectrique->id)],
            'statut' => ['required', Rule::in([
                MotoElectriqueStatut::Disponible->value,
                MotoElectriqueStatut::Reservee->value,
                MotoElectriqueStatut::Maintenance->value,
            ])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($motoElectrique->statut === MotoElectriqueStatut::Attribuee) {
            return back()->with('error', 'Une moto déjà attribuée à un dossier livré ne peut pas changer de statut manuellement.');
        }

        $motoElectrique->update([
            'marque' => strtoupper(trim($validated['marque'])),
            'modele' => trim($validated['modele']),
            'numero_chassis' => strtoupper(trim($validated['numero_chassis'])),
            'numero_moteur' => ! empty($validated['numero_moteur']) ? strtoupper(trim($validated['numero_moteur'])) : null,
            'immatriculation' => ! empty($validated['immatriculation']) ? strtoupper(trim($validated['immatriculation'])) : null,
            'statut' => $validated['statut'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('admin.motos-electriques.index')
            ->with('success', "Moto électrique {$motoElectrique->numero_chassis} mise à jour.");
    }
}
