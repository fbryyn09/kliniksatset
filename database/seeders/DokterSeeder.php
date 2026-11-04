<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Peran;
use App\Models\Dokter;

class DokterSeeder extends Seeder
{
    public function run(): void
    {
        // Mengambil role dokter
        $peranDokter = Peran::where('nama_peran', 'dokter')->firstOrFail();

        // Membuat akun pengguna dokter
        $pengguna = User::firstOrCreate(
            ['email' => 'dokter@klinik.com'],
            [
                'peran_id' => $peranDokter->id,
                'nama_pengguna' => 'Dokter Klinik',
                'password' => 'DokterKlinik123!',
                'status_aktif' => true,
            ]
        );

        // Membuat profil dokter
        Dokter::firstOrCreate(
            ['pengguna_id' => $pengguna->id],
            [
                'nomor_str' => 'STR-DUMMY-001',
                'spesialisasi' => 'Dokter Umum',
                'nomor_telepon' => '081234567890',
                'alamat' => 'Alamat Dokter',
            ]
        );
    }
}