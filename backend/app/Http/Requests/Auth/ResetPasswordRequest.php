<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * A new password chosen from the link of a reset email.
 */
class ResetPasswordRequest extends FormRequest
{
    /**
     * Anyone holding the link may reset: the token proves it came from the
     * email.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The token and address of the link, and the new password, which follows
     * Password::defaults() (AppServiceProvider).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }
}
