<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Peran;

class PeranSeeder extends Seeder
{
    public function run(): void
    {
        $daftarPeran = [
            [
                'nama_peran' => 'admin',
                'keterangan' => 'Mengelola pengguna, pasien, dokter, pendaftaran, dan laporan.',
            ],
            [
                'nama_peran' => 'dokter',
                'keterangan' => 'Melakukan pemeriksaan pasien dan mengelola rekam medis serta resep.',
            ],
            [
                'nama_peran' => 'petugas_klinik',
                'keterangan' => 'Mengelola obat, stok, tagihan, dan pembayaran pasien.',
            ],
        ];

        foreach ($daftarPeran as $peran) {
            Peran::firstOrCreate(
                ['nama_peran' => $peran['nama_peran']],
                ['keterangan' => $peran['keterangan']]
            );
        }
    }
}