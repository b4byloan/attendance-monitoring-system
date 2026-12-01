<?php

namespace App\Http\Requests\Account;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateAccountSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            'name' => [
                Rule::requiredIf(fn (): bool => ! $this->filled('first_name') && ! $this->filled('last_name')),
                'nullable',
                'string',
                'max:255',
            ],
            'first_name' => ['nullable', 'string', 'max:255', 'required_with:last_name'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255', 'required_with:first_name'],
            'email' => $user->isAdmin()
                ? ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)]
                : ['nullable', 'string', 'email', 'max:255'],
            'new_password' => ['nullable', 'string', 'confirmed', Password::defaults()],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'new_password' => 'new password',
        ];
    }
}
