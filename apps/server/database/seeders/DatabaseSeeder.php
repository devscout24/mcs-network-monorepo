<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserAndEngineerSeeder::class,
            ServiceSeeder::class,
            InspectionFormSeeder::class,
            ArticleSeeder::class,
            SiteSettingSeeder::class,
            PageContentSeeder::class,
            ContentCollectionSeeder::class,
        ]);

        // Sample bookings & jobs lifecycle only seeded for automated testing suites and local dev
        if (app()->environment(['testing', 'local'])) {
            $this->call([
                SampleBookingSeeder::class,
            ]);
        }
    }
}
