<?php

namespace App\Http\Requests\Admin\Inscription;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class Step4MotoRequest extends BaseInscriptionRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $maxKb = $this->maxFileSizeKb();
        $currentMotoId = $this->currentDossier()?->moto_thermiq_id;

        return [
            'modele' => ['nullable', 'string', 'max:120'],
            'immatriculation' => [
                'nullable',
                'string',
                'regex:/^[A-Z0-9]{7}RB$/i',
                Rule::unique('motos_thermiq', 'immatriculation')->ignore($currentMotoId),
            ],
            'numero_chassis' => [
                'nullable',
                'string',
                'max:18',
                Rule::unique('motos_thermiq', 'numero_chassis')->ignore($currentMotoId),
            ],
            'etat_acquisition' => ['nullable', Rule::in(['premiere_main', 'deuxieme_main'])],
            'carte_grise_ancien_proprietaire' => ['nullable', 'boolean'],
            'nom_ancien_proprietaire' => [
                'nullable',
                'string',
                'max:150',
            ],
            'carte_grise' => [
                'nullable',
                'file',
                "max:{$maxKb}",
            ],
            'photo_moto_thermiq' => [
                'nullable',
                'file',
                "max:{$maxKb}",
            ],
            'convention_vente' => [
                'nullable',
                'file',
                "max:{$maxKb}",
            ],
            'cip_ancien_proprietaire' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                "max:{$maxKb}",
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'immatriculation.unique' => 'Cette plaque d\'immatriculation est déjà enregistrée sur un autre dossier.',
            'immatriculation.regex' => 'La plaque doit contenir 9 caractères sans séparateur et se terminer par RB (ex. BJ12345RB).',
            'numero_chassis.unique' => 'Ce numéro de châssis est déjà enregistré sur un autre dossier.',
            'numero_chassis.max' => 'Le numéro de châssis ne peut pas dépasser 18 caractères.',
        ];
    }
}
