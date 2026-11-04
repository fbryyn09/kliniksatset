<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Peran;

class PetugasKlinikSeeder extends Seeder
{
    public function run(): void
    {
        // Mengambil role petugas klinik
        $peranPetugas = Peran::where('nama_peran', 'petugas_klinik')->firstOrFail();

        // Membuat akun pengguna petugas klinik
        User::firstOrCreate(
            ['email' => 'petugas@klinik.com'],
            [
                'peran_id' => $peranPetugas->id,
                'nama_pengguna' => 'Petugas Klinik',
                'password' => 'PetugasKlinik123!',
                'status_aktif' => true,
            ]
        );
    }
}