<?php

namespace Database\Seeders;

use App\Models\Message;
use App\Models\Villain;
use Carbon\Carbon;
use Faker\Generator as Faker;
use Illuminate\Database\Seeder;

/**
 * Contact form messages with made-up senders, from the last year.
 */
class MessagesTableSeeder extends Seeder
{
    /**
     * A few messages for each villain (none or more, at random), and 300 more
     * for Frieza (villain 1), whose dashboard shows full statistics.
     */
    public function run(Faker $faker): void
    {
        $last_villain_id = Villain::orderBy('id', 'DESC')->first()->id;

        for ($villain_id = 1; $villain_id <= $last_villain_id; $villain_id++) {
            while (rand(0, 2)) {
                $new_message = new Message;
                $new_message->villain_id = $villain_id;
                $new_message->full_name = $faker->firstName().' '.$faker->lastName();
                $new_message->email = $faker->email();
                $new_message->phone = $faker->phoneNumber();
                $new_message->content = $faker->text();
                $new_message->created_at = Carbon::now()->subDays(rand(0, 365));
                $new_message->updated_at = Carbon::now();
                $new_message->save();
            }
        }

        for ($i = 0; $i < 300; $i++) {
            $new_message = new Message;
            $new_message->villain_id = 1;
            $new_message->full_name = $faker->firstName().' '.$faker->lastName();
            $new_message->email = $faker->email();
            $new_message->phone = $faker->phoneNumber();
            $new_message->content = $faker->text();

            // Set a random created_at date
            $new_message->created_at = Carbon::now()->subDays(rand(0, 365));
            $new_message->updated_at = Carbon::now();

            $new_message->save();
        }
    }
}
