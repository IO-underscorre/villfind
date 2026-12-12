<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * A logged-in user changing their password, from the Blade profile or the SPA.
 * The current password proves that whoever holds the session is the owner.
 */
class UpdatePasswordRequest extends FormRequest
{
    // The Blade profile page shows the errors of each of its forms apart
    protected $errorBag = 'updatePassword';

    /**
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
