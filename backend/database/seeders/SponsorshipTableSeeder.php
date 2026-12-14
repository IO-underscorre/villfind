<?php

namespace Database\Seeders;

use App\Models\Sponsorship;
use Illuminate\Database\Seeder;

/**
 * The sponsorship plans of sponsorship.csv.
 */
class SponsorshipTableSeeder extends Seeder
{
    /**
     * One plan per row: name, price, hours and description.
     */
    public function run(): void
    {
        $csv_file = fopen(__DIR__.'/../data/sponsorship.csv', 'r');
        for ($row_count = 0; ($row_data = fgetcsv($csv_file)) != false; $row_count++) {
            if ($row_count) {
                $sponsorship = new Sponsorship;
                $sponsorship->name = $row_data[0];
                $sponsorship->price = $row_data[1];
                $sponsorship->hours = $row_data[2];
                $sponsorship->description = $row_data[3];
                $sponsorship->save();
            }
        }
    }
}
