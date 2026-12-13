<?php

namespace App\Functions;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Helper
{
    // Generate a unique slug from a given string: "name", then "name-1", "name-2"...
    // Soft-deleted rows count too, because they still hold their slug.
    public static function generateSlug($string, $model)
    {
        $original_slug = Str::slug($string, '-') ?: 'item';
        $has_trashed = in_array(SoftDeletes::class, class_uses_recursive($model));

        $slug = $original_slug;
        for ($suffix = 1; ($has_trashed ? $model::withTrashed() : $model::query())->where('slug', $slug)->exists(); $suffix++) {
            $slug = "{$original_slug}-{$suffix}";
        }

        return $slug;
    }

    // Format phone numbers from already approved international country code string and national phone number string with separators into an interantional phone number string
    public static function formatInternationalPhone($country_code, $national_number)
    {
        return $country_code.' '.preg_replace('/\D/', '', $national_number);
    }
}
