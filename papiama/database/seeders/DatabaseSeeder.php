<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with Papiama dummy data
     * while waiting for Meta Instagram Graph API credentials.
     */
    public function run(): void
    {
        $this->call(DummyDataSeeder::class);
        $this->call(ContentPlanSeeder::class);
    }
}
