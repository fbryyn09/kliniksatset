<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PeranSeeder::class,
            SuperAdminSeeder::class,
            AdminSeeder::class,
            DokterSeeder::class,
            PetugasKlinikSeeder::class,
        ]);
    }
}
