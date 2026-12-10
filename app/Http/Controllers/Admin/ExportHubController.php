<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DossierStatut;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateFilteredExportJob;
use App\Models\GeneratedExport;
use App\Models\SavedFilter;
use App\Models\User;
use App\Services\FilteredExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ExportHubController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->canAny(['exports.pdf', 'documents.imprimer']), 403);

        $savedFilters = SavedFilter::query()
            ->where('user_id', $user->id)
            ->where('scope', 'exports')
            ->latest('id')
            ->get();

        $exports = GeneratedExport::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(20)
            ->get();

        $agents = User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('admin.exports.index', [
            'domains' => FilteredExportService::DOMAINS,
            'statuts' => DossierStatut::cases(),
            'agents' => $agents,
            'savedFilters' => $savedFilters,
            'exports' => $exports,
            'currentFilters' => $request->only(['domain', 'format', 'statut', 'agent_id', 'modele', 'commune', 'date_debut', 'date_fin', 'search']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->canAny(['exports.pdf', 'documents.imprimer']), 403);

        $validated = $request->validate([
            'domain' => ['required', Rule::in(array_keys(FilteredExportService::DOMAINS))],
            'format' => ['required', Rule::in(['pdf', 'xlsx'])],
            'statut' => ['nullable', 'string', 'max:30'],
            'agent_id' => ['nullable', 'integer', 'exists:users,id'],
            'modele' => ['nullable', 'string', 'max:100'],
            'commune' => ['nullable', 'string', 'max:100'],
            'date_debut' => ['nullable', 'date'],
            'date_fin' => ['nullable', 'date'],
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $filters = array_filter([
            'statut' => $validated['statut'] ?? null,
            'agent_id' => $validated['agent_id'] ?? null,
            'modele' => $validated['modele'] ?? null,
            'commune' => $validated['commune'] ?? null,
            'date_debut' => $validated['date_debut'] ?? null,
            'date_fin' => $validated['date_fin'] ?? null,
            'search' => $validated['search'] ?? null,
        ], fn ($v): bool => $v !== null && $v !== '');

        $export = GeneratedExport::create([
            'user_id' => $user->id,
            'domain' => $validated['domain'],
            'format' => $validated['format'],
            'status' => 'pending',
            'filters' => $filters,
        ]);

        $routeParameters = array_merge(
            ['domain' => $validated['domain'], 'format' => $validated['format']],
            $filters
        );

        try {
            GenerateFilteredExportJob::dispatchSync($export->id);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('admin.exports.index', $routeParameters)
                ->with('error', 'La génération de l’export a échoué. Consultez le statut et le détail dans l’historique.');
        }

        return redirect()
            ->route('admin.exports.index', $routeParameters)
            ->with('success', 'Export généré et disponible au téléchargement.');
    }

    public function download(Request $request, GeneratedExport $export): StreamedResponse
    {
        $user = $request->user();
        abort_unless(
            $user && ($export->user_id === $user->id || $user->hasRole('admin')),
            403
        );

        if ($export->status !== 'ready' || ! $export->file_path) {
            abort(404);
        }

        $disk = (string) config('soroc.documents.disk', 'local');
        if (! Storage::disk($disk)->exists($export->file_path)) {
            abort(404);
        }

        $mime = $export->format === 'xlsx'
            ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            : 'application/pdf';

        $filename = $export->filename ?: "export-{$export->domain}.{$export->format}";

        return response()->stream(
            function () use ($disk, $export): void {
                $stream = Storage::disk($disk)->readStream($export->file_path);
                if (! is_resource($stream)) {
                    return;
                }
                try {
                    while (! feof($stream)) {
                        echo fread($stream, 8192);
                        flush();
                    }
                } finally {
                    fclose($stream);
                }
            },
            200,
            [
                'Content-Type' => $mime,
                'Content-Disposition' => 'attachment; filename="'.addcslashes($filename, '"\\').'"',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
