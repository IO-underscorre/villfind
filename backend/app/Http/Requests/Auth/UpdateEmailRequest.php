<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A logged-in user asking to move their account to another address. The
 * current password proves that whoever holds the session is the owner.
 *
 * There is no "already taken" rule on purpose: it would tell who is
 * registered. RequestEmailChange handles a taken address without saying so.
 */
class UpdateEmailRequest extends FormRequest
{
    /**
     * A lower case address other than the current one, checked one rule at a
     * time, and the current password.
     *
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
     * The message for the current address, in place of the generic not_in one.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.not_in' => __('This is already your email address.'),
        ];
    }
}
