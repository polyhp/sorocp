<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class UserFormRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        return $user->hasRole('admin') || $user->can('utilisateurs.gerer');
    }

    /**
     * Shared validation rules for creating and updating staff/admin accounts.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function baseRules(?User $ignoredUser = null): array
    {
        return [
            'nom' => ['required', 'string', 'max:100'],
            'prenom' => ['required', 'string', 'max:100'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($ignoredUser?->id),
            ],
            'role' => ['required', 'string', Rule::in(UserRole::values())],
        ];
    }
}
