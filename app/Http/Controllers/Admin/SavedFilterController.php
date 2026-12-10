<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SavedFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SavedFilterController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'scope' => ['nullable', 'string', 'max:40'],
            'filters' => ['required', 'array'],
        ]);

        SavedFilter::create([
            'user_id' => $user->id,
            'scope' => $validated['scope'] ?? 'exports',
            'name' => trim($validated['name']),
            'filters' => array_filter($validated['filters'], fn ($v): bool => $v !== null && $v !== ''),
        ]);

        return back()->with('success', "Filtre favori « {$validated['name']} » enregistré.");
    }

    public function destroy(Request $request, SavedFilter $savedFilter): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $savedFilter->user_id === $user->id, 403);

        $savedFilter->delete();

        return back()->with('success', 'Filtre favori supprimé.');
    }
}
