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
            LocationSeeder::class,
            UserSeeder::class,
            CatalogSeeder::class,
            PromoCodeSeeder::class,
            OrderSeeder::class,
            ContentAndSettingsSeeder::class,
        ]);
    }
}
