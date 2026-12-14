<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A visitor's message to a villain, sent from the contact form of the public
 * profile page. No account is needed: the visitor leaves a name and an
 * address for the villain to answer by email.
 */
class MessageRequest extends FormRequest
{
    /**
     * Anyone may write: the route limits it to a few messages a minute per IP.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The villain must exist and not be deleted. The phone is free text, up to
     * 15 characters.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'villain_id' => ['required', Rule::exists('villains', 'id')->whereNull('deleted_at')],
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:15',
            'content' => 'required|string|min:10|max:1000',
        ];
    }
}
