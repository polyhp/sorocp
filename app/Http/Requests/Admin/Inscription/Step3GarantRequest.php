<?php

namespace App\Http\Requests\Admin\Inscription;

use App\Models\Client;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

class Step3GarantRequest extends BaseInscriptionRequest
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
            'meme_adresse_client' => ['nullable', 'boolean'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'lieu_travail' => ['nullable', 'string', 'max:255'],
            'lien_avec_client' => ['nullable', 'string', 'max:80'],
            'profession' => ['nullable', 'string', 'max:120'],
            'cip' => ['nullable', 'string', 'regex:/^[0-9]{10}$/'],
            'cip_garant' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
            'photo_garant' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
        ];
    }

    /**
     * Ensure guarantor CIP differs from client CIP.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('cip') || blank($this->input('cip'))) {
                    return;
                }

                $dossier = $this->currentDossier();
                $clientCipHash = $dossier?->client?->cip_hash;

                if ($clientCipHash && Client::hashCip($this->string('cip')->toString()) === $clientCipHash) {
                    $validator->errors()->add('cip', 'Le numéro CIP du garant doit être différent de celui du client.');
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
            'date_naissance.before_or_equal' => "Le garant doit avoir au moins {$minAge} ans.",
            'telephone.regex' => 'Le téléphone doit commencer par +22901 et être suivi de 8 chiffres.',
            'cip.regex' => 'Le NIP de la carte CIP doit contenir exactement 10 chiffres.',
        ];
    }
}
