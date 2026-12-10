<?php

namespace App\Http\Requests\Admin\Inscription;

use Illuminate\Contracts\Validation\ValidationRule;

class Step1EligibilityRequest extends BaseInscriptionRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'possede_moto_thermiq' => ['nullable', 'boolean'],
            'a_droit_taxi' => ['nullable', 'boolean'],
        ];
    }
}
