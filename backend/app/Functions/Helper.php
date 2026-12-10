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

    // Generate a string of text containing five empty, half or full star icons (font awesome tags) to display the given the rating and the max rating
    public static function iconifyRating($rating, $max_rating = 5)
    {
        if ($max_rating != 5) {
            $rating = ($rating / $max_rating) * 5;
        }

        $rating_in_stars = '';

        for ($i = 0; $i < 5; $i++) {
            if ($rating - $i > 0.75) {
                $rating_in_stars .= '<i class="fa-solid fa-star"></i>';
            } elseif ($rating - $i > 0.25) {
                $rating_in_stars .= '<i class="fa-regular fa-star-half-stroke"></i>';
            } else {
                $rating_in_stars .= '<i class="fa-regular fa-star"></i>';
            }
        }

        return $rating_in_stars;
    }

    // Format phone numbers from already approved international country code string and national phone number string with separators into an interantional phone number string
    public static function formatInternationalPhone($country_code, $national_number)
    {
        return $country_code . ' ' . preg_replace('/\D/', '', $national_number);
    }
}
