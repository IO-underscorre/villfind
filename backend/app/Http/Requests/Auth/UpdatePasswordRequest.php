<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * A logged-in user changing their password. The current password proves that
 * whoever holds the session is the owner.
 */
class UpdatePasswordRequest extends FormRequest
{
    /**
     * The current password, and the new one, which follows
     * Password::defaults() (AppServiceProvider).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }
}
