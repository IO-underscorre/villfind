<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A logged-in user asking to move their account to another address, from the
 * Blade profile or the SPA. The current password proves that whoever holds
 * the session is the owner.
 *
 * There is no "already taken" rule on purpose: it would tell who is
 * registered. RequestEmailChange handles a taken address without saying so.
 */
class UpdateEmailRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => [
                'bail', 'required', 'string', 'lowercase', 'email', 'max:255',
                Rule::notIn([$this->user()->email]),
            ],
            'current_password' => ['required', 'string', 'current_password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.not_in' => 'This is already your email address.',
        ];
    }
}
