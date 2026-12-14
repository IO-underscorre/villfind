<?php

namespace App\Functions;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Small helpers shared by the actions that save villains.
 */
class Helper
{
    /**
     * A slug unique in the model's table: "name", then "name-1", "name-2"…
     * Soft deleted rows count too, because they still hold their slug. A
     * string with nothing to keep in a slug gives "item".
     *
     * @param  string  $string  the text to make a slug of, usually a name
     * @param  string  $model  the class of a model with a slug column
     */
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

    /**
     * An international phone number, "+39 3331234567": the validated country
     * code, a space, then the national number's digits without separators.
     */
    public static function formatInternationalPhone($country_code, $national_number)
    {
        return $country_code.' '.preg_replace('/\D/', '', $national_number);
    }
}
