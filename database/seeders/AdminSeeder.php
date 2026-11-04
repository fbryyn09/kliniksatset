<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Peran;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $peranAdmin = Peran::where('nama_peran', 'admin')->firstOrFail();

        User::firstOrCreate(
            ['email' => 'admin@klinik.com'],
            [
                'peran_id' => $peranAdmin->id,
                'nama_pengguna' => 'Administrator',
                'password' => 'AdminKlinik123!',
                'status_aktif' => true,
            ]
        );
    }
}