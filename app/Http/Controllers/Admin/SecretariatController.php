<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\MergeDossierPdfsJob;
use App\Models\Dossier;
use App\Queries\DossierFilterQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecretariatController extends Controller
{
    /**
     * Read-only Secretariat search across all clients/dossiers for consultation & printing.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->can('documents.imprimer'), 403);

        $search = $request->string('search')->trim()->toString();

        $dossiers = DossierFilterQuery::build($request, $user)
            ->with(['client.localisation', 'motoThermiq', 'motoElectrique', 'contractType', 'activeDocuments'])
            ->latest('id')
            ->cursorPaginate(15)
            ->withQueryString();

        return view('admin.secretariat.index', [
            'dossiers' => $dossiers,
            'search' => $search,
        ]);
    }

    /**
     * Read-only Secretariat document viewer for a single client dossier.
     */
    public function show(Request $request, Dossier $dossier): View
    {
        Gate::authorize('view', $dossier);
        abort_unless($request->user() && $request->user()->can('documents.imprimer'), 403);

        $dossier->load([
            'client.localisation',
            'garant.localisation',
            'motoThermiq',
            'motoElectrique',
            'contractType',
            'documents' => fn ($query) => $query->orderByDesc('id'),
        ]);

        return view('admin.secretariat.show', [
            'dossier' => $dossier,
        ]);
    }

    /**
     * Generate the merged dossier PDF before returning its download link.
     */
    public function requestFullPrint(Request $request, Dossier $dossier): JsonResponse
    {
        Gate::authorize('view', $dossier);
        abort_unless($request->user() && $request->user()->can('documents.imprimer'), 403);

        $token = Str::uuid()->toString();
        MergeDossierPdfsJob::putState($token, [
            'status' => 'pending',
            'dossier_id' => $dossier->id,
        ]);

        try {
            MergeDossierPdfsJob::dispatchSync($token, $dossier->id, $request->user()->id);
        } catch (\Throwable $exception) {
            report($exception);
            MergeDossierPdfsJob::putState($token, [
                'status' => 'failed',
                'dossier_id' => $dossier->id,
                'message' => 'La fusion PDF a échoué. Vérifiez la disponibilité des documents du dossier.',
            ]);

            return response()->json([
                'token' => $token,
                'status' => 'failed',
                'message' => 'La fusion PDF a échoué. Vérifiez la disponibilité des documents du dossier.',
            ], 500);
        }

        $state = MergeDossierPdfsJob::getState($token);
        $status = (string) ($state['status'] ?? 'pending');

        return response()->json([
            'token' => $token,
            'status' => $status,
            'status_url' => route('admin.secretariat.full-print.status', ['dossier' => $dossier, 'token' => $token], false),
            'download_url' => $status === 'ready'
                ? route('admin.secretariat.full-print.download', ['dossier' => $dossier, 'token' => $token], false)
                : null,
            'message' => $state['message'] ?? null,
        ]);
    }

    /**
     * Read status for compatibility with clients that poll the merge endpoint.
     */
    public function fullPrintStatus(Request $request, Dossier $dossier, string $token): JsonResponse
    {
        Gate::authorize('view', $dossier);
        abort_unless($request->user() && $request->user()->can('documents.imprimer'), 403);

        $state = MergeDossierPdfsJob::getState($token);

        if (! $state || (int) ($state['dossier_id'] ?? 0) !== $dossier->id) {
            return response()->json(['status' => 'missing'], 404);
        }

        return response()->json([
            'status' => $state['status'],
            'download_url' => ($state['status'] ?? '') === 'ready'
                ? route('admin.secretariat.full-print.download', ['dossier' => $dossier, 'token' => $token], false)
                : null,
            'documents_count' => $state['documents_count'] ?? 0,
        ]);
    }

    /**
     * Stream merged PDF and record download/print event in immutable audit log.
     */
    public function downloadFullPrint(Request $request, Dossier $dossier, string $token): StreamedResponse
    {
        Gate::authorize('view', $dossier);
        abort_unless($request->user() && $request->user()->can('documents.imprimer'), 403);

        $state = MergeDossierPdfsJob::getState($token);
        if (! $state || ($state['status'] ?? '') !== 'ready' || (int) ($state['dossier_id'] ?? 0) !== $dossier->id) {
            abort(404);
        }

        $disk = (string) config('soroc.documents.disk', 'local');
        $path = (string) ($state['path'] ?? '');
        if ($path === '' || ! Storage::disk($disk)->exists($path)) {
            abort(404);
        }

        $isPrint = $request->query('action') === 'print';
        $event = $isPrint ? 'full_dossier_printed' : 'full_dossier_downloaded';

        activity('documents')
            ->causedBy($request->user())
            ->performedOn($dossier)
            ->event($event)
            ->withProperties([
                'dossier_id' => $dossier->id,
                'dossier_numero' => $dossier->numero,
                'action' => $isPrint ? 'print' : 'download',
            ])
            ->log(($isPrint ? 'Impression' : 'Téléchargement')." du dossier complet fusionné {$dossier->numero}");

        $filename = (string) ($state['filename'] ?? "dossier-{$dossier->numero}.pdf");
        $disposition = $isPrint ? 'inline' : 'attachment';

        return response()->stream(
            function () use ($disk, $path): void {
                $stream = Storage::disk($disk)->readStream($path);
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
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => $disposition.'; filename="'.addcslashes($filename, '"\\').'"',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
