<?php

namespace App\Http\Requests\Dashboard;

use App\Media\VillainMedia;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The villain form of the dashboard, to create the villain or edit it, with
 * its image and CV.
 */
class VillainRequest extends FormRequest
{
    /**
     * Any account with access to the route: the controller acts only on the
     * account's own villain.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Image and CV are optional, so an edit can keep the stored ones. The phone
     * holds 8 to 15 digits, with spaces, dots, dashes or brackets between them,
     * and needs the international prefix beside it.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|min:3|max:250',
            // Stored re-encoded (see VillainMedia)
            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
                'dimensions:max_width='.VillainMedia::UPLOAD_MAX_SIDE.',max_height='.VillainMedia::UPLOAD_MAX_SIDE,
            ],
            'cv' => 'nullable|file|mimes:pdf|max:2048',
            'phone' => 'nullable|string|min:8|max:25|regex:/^(?=(?:[^\d]*\d){8,15}[^\d]*$)[\d().,\s-]+$/',
            'country_code' => 'required_with:phone|string|min:2|max:4|regex:/^\+\d{1,3}$/',
            'contact_email' => 'nullable|email|max:255',
            'universe_id' => 'required|exists:universes,id',
            'skills' => 'required|array',
            'skills.*' => 'exists:skills,id',
            'services' => 'nullable|array',
            'services.*' => 'exists:services,id',
        ];
    }
}
