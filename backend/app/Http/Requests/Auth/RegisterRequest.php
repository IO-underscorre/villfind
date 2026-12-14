<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * A new client account: the name others see, the email and the password.
 */
class RegisterRequest extends FormRequest
{
    /**
     * Anyone may register: the "guest" middleware keeps signed-in accounts
     * out.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The address must be new, written in lower case, and have a domain with
     * a dot. The password follows Password::defaults() (AppServiceProvider).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|min:2|max:100',
            'email' => 'required|unique:users,email|lowercase|email|min:3|max:255|regex:/^[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$/',
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }
}
