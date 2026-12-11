<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the reference data every installation needs: subjects and courses.
     * Safe to run again on a database that already has data.
     *
     * No accounts are created here. Create the first administrator with
     * `php artisan campusnotes:admin you@example.edu`, and load optional
     * demonstration content with `php artisan db:seed --class=DemoDataSeeder`.
     */
    public function run(): void
    {
        $this->call(CourseCatalogSeeder::class);
    }
}
