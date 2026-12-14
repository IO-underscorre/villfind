<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * The demo data of "npm run db:fresh": the villains of database/data/*.csv,
 * with their accounts, reviews, messages, sponsorships and page views.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Runs the seeders in the order their keys need: the lists, the accounts
     * and villains, then what belongs to the villains.
     */
    public function run(): void
    {
        $this->call([
            SkillsTableSeeder::class,
            UniversesTableSeeder::class,
            ServicesTableSeeder::class,
            RatingsTableSeeder::class,
            UsersTableSeeder::class,
            VillainsTableSeeder::class,
            MessagesTableSeeder::class,
            SkillVillainTableSeeder::class,
            ServiceVillainTableSeeder::class,
            RatingVillainTableSeeder::class,
            SponsorshipTableSeeder::class,
            SponsorshipVillainTableSeeder::class,
            ViewsTableSeeder::class,
        ]);
    }
}
