<?php

namespace App\Http\Requests\Admin\Inscription;

use App\Enums\DossierStatut;
use App\Models\Client;
use App\Models\Dossier;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

class Step2ClientRequest extends BaseInscriptionRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $minAgeCutoff = $this->minimumAgeCutoff();
        $maxKb = $this->maxFileSizeKb();

        return [
            'nom' => ['nullable', 'string', 'max:100'],
            'prenom' => ['nullable', 'string', 'max:100'],
            'date_naissance' => ['nullable', 'date', "before_or_equal:{$minAgeCutoff}"],
            'telephone' => ['nullable', 'string', 'regex:/^\+22901[0-9]{8}$/'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'cip' => ['nullable', 'string', 'regex:/^[0-9]{10}$/'],
            'numero_droit_taxi' => ['nullable', 'string', 'max:10'],
            'date_expiration_droit_taxi' => ['nullable', 'date'],
            'cip_recto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
            'photo_client' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
            'droit_taxi' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
        ];
    }

    /**
     * Detect duplicate CIP, duplicate phone number, or existing active dossier.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['cip', 'telephone'])) {
                    return;
                }

                $dossier = $this->currentDossier();
                $currentClientId = $dossier?->client_id;
                $cip = trim($this->string('cip')->toString());
                $telephone = trim($this->string('telephone')->toString());

                $duplicateCipClient = $cip !== ''
                    ? Client::query()
                        ->where('cip_hash', Client::hashCip($cip))
                        ->when($currentClientId !== null, fn ($q) => $q->whereKeyNot($currentClientId))
                        ->first()
                    : null;

                if ($duplicateCipClient) {
                    $validator->errors()->add('cip', 'Doublon détecté : ce numéro CIP est déjà enregistré pour un autre client.');
                }

                $duplicatePhoneClient = $telephone !== ''
                    ? Client::query()
                        ->where('telephone', $telephone)
                        ->when($currentClientId !== null, fn ($q) => $q->whereKeyNot($currentClientId))
                        ->first()
                    : null;

                if ($duplicatePhoneClient) {
                    $validator->errors()->add('telephone', 'Doublon détecté : ce numéro de téléphone est déjà utilisé par un autre client.');
                }

                $matchedClientId = $currentClientId ?? $duplicateCipClient?->id ?? $duplicatePhoneClient?->id;

                if ($matchedClientId !== null) {
                    $activeDossierExists = Dossier::withoutRoleScope()
                        ->where('client_id', $matchedClientId)
                        ->when($dossier !== null, fn ($q) => $q->whereKeyNot($dossier->id))
                        ->whereIn('statut', [DossierStatut::Soumis->value, DossierStatut::Valide->value])
                        ->exists();

                    if ($activeDossierExists) {
                        $validator->errors()->add('cip', 'Un dossier actif (soumis ou validé) existe déjà pour ce client.');
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $minAge = (int) config('soroc.minimum_age', 18);

        return [
            'date_naissance.before_or_equal' => "Le client doit avoir au moins {$minAge} ans.",
            'telephone.regex' => 'Le téléphone doit commencer par +22901 et être suivi de 8 chiffres.',
            'cip.regex' => 'Le NIP de la carte CIP doit contenir exactement 10 chiffres.',
            'numero_droit_taxi.max' => 'Le numéro du droit taxi ne peut pas dépasser 10 caractères.',
        ];
    }
}
