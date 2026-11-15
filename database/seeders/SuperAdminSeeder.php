<?php

namespace Database\Seeders;

use App\Models\Peran;
use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $peranSuperAdmin = Peran::where('nama_peran', 'super_admin')->firstOrFail();

        User::firstOrCreate(
            ['email' => env('SUPERADMIN_EMAIL', 'superadmin@klinik.com')],
            [
                'peran_id' => $peranSuperAdmin->id,
                'nama_pengguna' => 'Super Administrator',
                'password' => env('SUPERADMIN_PASSWORD', 'SuperAdminKlinik123!'),
                'status_aktif' => true,
            ]
        );
    }
}
