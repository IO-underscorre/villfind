<?php

namespace Database\Seeders;

use App\Models\Rating;
use Illuminate\Database\Seeder;

/**
 * The star values of ratings.csv, 1 to 5.
 */
class RatingsTableSeeder extends Seeder
{
    /**
     * One value per row.
     */
    public function run(): void
    {
        $csv_file = fopen(__DIR__.'/../data/ratings.csv', 'r');

        for ($row_count = 0; ($row_data = fgetcsv($csv_file)) != false; $row_count++) {
            if ($row_count) {
                $new_rating = new Rating;
                $new_rating->value = $row_data[0];

                $new_rating->save();
            }
        }
    }
}
