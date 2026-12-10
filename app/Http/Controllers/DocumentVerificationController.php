<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DocumentVerificationController extends Controller
{
    public function show(string $token): View
    {
        $document = Document::query()
            ->with('dossier')
            ->where('verification_token', $token)
            ->firstOrFail();

        $disk = (string) config('soroc.documents.disk', 'local');
        $isAuthentic = false;

        if ($document->sha256 && Storage::disk($disk)->exists($document->chemin_prive)) {
            $stream = Storage::disk($disk)->readStream($document->chemin_prive);

            if (! is_resource($stream)) {
                throw new \RuntimeException('Impossible de lire le fichier à vérifier.');
            }

            try {
                $hash = hash_init('sha256');
                hash_update_stream($hash, $stream);
                $actualHash = hash_final($hash);
            } finally {
                fclose($stream);
            }

            $isAuthentic = hash_equals($document->sha256, $actualHash);
        }

        return view('documents.verify', [
            'document' => $document,
            'isAuthentic' => $isAuthentic,
        ]);
    }
}
