<?php

namespace Database\Seeders;

use App\Models\Sponsorship;
use App\Models\Villain;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Sponsorship purchases for about a third of the villains, without a Stripe
 * transaction.
 */
class SponsorshipVillainTableSeeder extends Seeder
{
    /**
     * One to three plans for each chosen villain. Each runs out within its
     * plan's hours (24, 72 or 144), or most often expired long ago.
     */
    public function run(): void
    {
        $villains = Villain::all();
        $sponsorships = Sponsorship::all();

        foreach ($villains as $villain) {
            if (rand(0, 100) <= 30) {
                $number_sponsorships = rand(1, 3);
                $associated_sponsorship = $sponsorships->random($number_sponsorships);

                foreach ($associated_sponsorship as $sponsorship) {
                    switch ($sponsorship->id) {
                        case 1:
                            // Expires within 24 hours
                            $expiration_date = Carbon::now()->addHours(rand(1, 24));
                            break;
                        case 2:
                            // Expires within 72 hours
                            $expiration_date = Carbon::now()->addHours(rand(1, 72));
                            break;
                        case 3:
                            // Expires within 144 hours
                            $expiration_date = Carbon::now()->addHours(rand(1, 144));
                            break;
                    }

                    // Already expired
                    if (rand(0, 100) <= 60) {
                        $expiration_date = Carbon::now()->subDays(rand(1, 1000));
                    }

                    DB::table('sponsorship_villain')->insert([
                        'villain_id' => $villain->id,
                        'sponsorship_id' => $sponsorship->id,
                        'purchase_price' => $sponsorship->price,
                        'expiration_date' => $expiration_date,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }
}
