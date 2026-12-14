<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A new account together with its villain. The villain's name is also the
 * account's.
 */
class RegisterVillainRequest extends RegisterRequest
{
    /**
     * The account's rules, with the villain's longer name, its universe and at
     * least one skill.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'name' => 'required|string|min:3|max:250',
            'universe_id' => 'required|exists:universes,id',
            'skills' => 'required|array',
            'skills.*' => 'exists:skills,id',
        ];
    }
}
