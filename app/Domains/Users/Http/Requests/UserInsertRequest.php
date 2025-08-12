<?php

namespace App\Domains\Users\Http\Requests;

use App\Domains\Users\Enums\Gender;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class UserInsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'username' => ['nullable', 'string', 'max:50', Rule::unique('users', 'username')],

            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:20'],

            'password' => ['required', 'confirmed', Rules\Password::defaults()],

            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', Rule::enum(Gender::class)],

            'address_line1' => ['nullable', 'string', 'max:150'],
            'address_line2' => ['nullable', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:100'],

            'accepts_marketing' => ['sometimes', 'boolean'],
            'referral_code' => ['nullable', 'string', 'max:50'],

            // The following are typically system-managed but allow optional validation if provided
            'two_factor_enabled' => ['sometimes', 'boolean'],
            'two_factor_secret' => ['nullable', 'string'],
            'two_factor_recovery_codes' => ['nullable', 'string'],
        ];
    }

    public function attributes(): array
    {
        return [
            'email' => 'email address',
            'postal_code' => 'postal code',
            'date_of_birth' => 'date of birth',
        ];
    }
}
