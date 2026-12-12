<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A logged-in user deleting their own account, from the Blade profile or the
 * SPA. The password proves that whoever holds the session is the owner.
 */
class DeleteAccountRequest extends FormRequest
{
    // The Blade profile page shows the errors of each of its forms apart
    protected $errorBag = 'userDeletion';

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'current_password'],
        ];
    }
}
