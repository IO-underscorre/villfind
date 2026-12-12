<?php

namespace Database\Seeders;

use App\Models\Sponsorship;
use Illuminate\Database\Seeder;

class SponsorshipTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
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
