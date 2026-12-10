<?php

namespace App\Http\Requests\Admin\Inscription;

use App\Enums\DocumentType;
use App\Models\Dossier;
use Illuminate\Foundation\Http\FormRequest;

abstract class BaseInscriptionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $telephone = $this->input('telephone');

        if (! is_string($telephone)) {
            return;
        }

        $telephone = preg_replace('/\s+/', '', trim($telephone)) ?? '';

        $this->merge([
            'telephone' => $telephone === '+22901' || $telephone === '' ? null : $telephone,
        ]);
    }

    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        return $user->hasRole('admin') || $user->canAny(['clients.creer', 'clients.modifier']);
    }

    protected function currentDossier(): ?Dossier
    {
        $dossier = $this->route('dossier');

        return $dossier instanceof Dossier ? $dossier : null;
    }

    protected function dossierHasDocument(DocumentType $type): bool
    {
        $dossier = $this->currentDossier();

        if (! $dossier) {
            return false;
        }

        return $dossier->activeDocuments()->where('type', $type->value)->exists();
    }

    protected function minimumAgeCutoff(): string
    {
        $minAge = (int) config('soroc.minimum_age', 18);

        return now()->subYears($minAge)->toDateString();
    }

    protected function maxFileSizeKb(): int
    {
        return (int) config('soroc.documents.max_size_kb', 5120);
    }
}
