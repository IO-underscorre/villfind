<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * One verified account for each villain of villains.csv: the account of row
 * n is "test{n}@test", with the password "test{n}".
 */
class UsersTableSeeder extends Seeder
{
    /**
     * Creates the accounts in the order of the rows, so that account n owns
     * villain n (see VillainsTableSeeder).
     */
    public function run(): void
    {
        $csv_file = fopen(__DIR__.'/../data/villains.csv', 'r');

        for ($row_count = 0; ($row_data = fgetcsv($csv_file)) != false; $row_count++) {
            if ($row_count) {
                $new_user = new User;
                // The account takes the name of the villain on the same row
                $new_user->name = $row_data[0];
                $new_user->email = 'test'.$row_count.'@test';
                $new_user->password = Hash::make('test'.$row_count);
                // Test accounts can use the admin area right away
                $new_user->email_verified_at = now();

                $new_user->save();
            }
        }
    }
}
