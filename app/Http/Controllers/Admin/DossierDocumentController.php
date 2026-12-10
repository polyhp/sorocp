<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Dossier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sert les pièces d'un dossier depuis le stockage PRIVÉ (colonne documents.chemin_prive).
 * Utilisable par <img>, <iframe> et la visionneuse, uniquement pour un utilisateur connecté et autorisé.
 *
 * ⚠ Si vous avez déjà un contrôleur/route qui fait cela, gardez le vôtre et corrigez-le : ce fichier
 *   sert de référence (contrôle du dossier, droit, type réel, audit).
 */
class DossierDocumentController extends Controller
{
    /** Types affichables directement. Tout le reste est forcé en téléchargement. */
    private const MIMES_AFFICHABLES = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

    public function show(Request $request, Dossier $dossier, Document $document): StreamedResponse
    {
        abort_unless((int) $document->dossier_id === (int) $dossier->id, 404);
        abort_unless($request->user()?->can('clients.documents.voir'), 403);

        // ADAPTER : le disque utilisé par votre service d'envoi (SecureDocumentStorage)
        $disk = Storage::disk(config('soroc.documents.disk', 'local'));
        $chemin = $document->chemin_prive;

        abort_unless($chemin && $disk->exists($chemin), 404);

        // Type RÉEL du fichier (jamais celui déclaré par l'utilisateur) + liste blanche
        $mime = $disk->mimeType($chemin) ?: 'application/octet-stream';
        $affichable = in_array($mime, self::MIMES_AFFICHABLES, true);
        $telecharger = $request->boolean('telecharger') || ! $affichable;

        // Audit : ouverture en grand et téléchargement tracés ; les miniatures (avatars, listes) non.
        if ($request->query('vue') !== 'miniature') {
            activity('documents')
                ->performedOn($document)
                ->causedBy($request->user())
                ->withProperties([
                    'dossier' => $dossier->numero,
                    'type' => $document->type?->value,
                    'ip' => $request->ip(),
                ])
                ->log($telecharger ? 'document_telecharge' : 'document_consulte');
        }

        return $disk->response($chemin, $document->nom_original ?: basename($chemin), [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ], $telecharger ? 'attachment' : 'inline');
    }
}
