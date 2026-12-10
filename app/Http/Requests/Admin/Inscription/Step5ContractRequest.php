<?php

namespace App\Http\Requests\Admin\Inscription;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class Step5ContractRequest extends BaseInscriptionRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'contract_type_id' => [
                'nullable',
                'integer',
                Rule::exists('contract_types', 'id')->where('est_actif', true),
            ],
            'acompte' => ['nullable', 'integer', 'min:0'],
            'date_signature' => ['nullable', 'date'],
            'date_debut' => [
                'nullable',
                'date',
                Rule::when($this->filled('date_signature'), ['after_or_equal:date_signature']),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_debut.after_or_equal' => 'La date de début doit être postérieure ou égale à la date de signature.',
            'acompte.min' => 'L\'acompte ne peut pas être négatif (0 autorisé).',
        ];
    }
}
