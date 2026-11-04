<?php

namespace Tests\Feature;

use App\Enums\StatusKunjungan;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_shows_real_statistics(): void
    {
        $admin = User::factory()->admin()->create();
        $dokter = Dokter::factory()->create();

        Pasien::factory()->count(3)->create();
        $pasien = Pasien::first();

        Kunjungan::factory()->create([
            'pasien_id' => $pasien->id,
            'dokter_id' => $dokter->id,
            'tanggal_kunjungan' => today()->toDateString(),
            'status_kunjungan' => StatusKunjungan::Menunggu->value,
        ]);

        Kunjungan::factory()->create([
            'pasien_id' => $pasien->id,
            'dokter_id' => $dokter->id,
            'tanggal_kunjungan' => today()->toDateString(),
            'status_kunjungan' => StatusKunjungan::Selesai->value,
        ]);

        Obat::create([
            'kode_obat' => 'OBT-001',
            'nama_obat' => 'Paracetamol',
            'satuan' => 'Tablet',
            'stok' => 2,
            'stok_minimum' => 5,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('statistik', function (array $statistik): bool {
                return $statistik['total_pasien'] === 3
                    && $statistik['total_dokter'] === 1
                    && $statistik['antrean_hari_ini'] === 1
                    && $statistik['kunjungan_selesai'] === 1
                    && $statistik['total_obat'] === 1
                    && $statistik['stok_menipis'] === 1;
            });
    }

    public function test_doctor_dashboard_only_counts_their_own_visits(): void
    {
        $dokterUser = User::factory()->dokter()->create();
        $dokter = Dokter::factory()->forUser($dokterUser)->create();

        $dokterLain = Dokter::factory()->create();

        Kunjungan::factory()->create([
            'dokter_id' => $dokter->id,
            'tanggal_kunjungan' => today()->toDateString(),
            'status_kunjungan' => StatusKunjungan::Menunggu->value,
        ]);

        Kunjungan::factory()->create([
            'dokter_id' => $dokterLain->id,
            'tanggal_kunjungan' => today()->toDateString(),
            'status_kunjungan' => StatusKunjungan::Menunggu->value,
        ]);

        $this->actingAs($dokterUser)
            ->get(route('dokter.dashboard'))
            ->assertOk()
            ->assertViewHas('statistik', function (array $statistik): bool {
                return $statistik['antrean_hari_ini'] === 1
                    && $statistik['sudah_diperiksa'] === 0
                    && $statistik['total_pasien'] === 1;
            });
    }

    public function test_staff_dashboard_shows_low_stock_medicines(): void
    {
        $petugas = User::factory()->petugas()->create();

        Obat::create([
            'kode_obat' => 'OBT-001',
            'nama_obat' => 'Paracetamol',
            'satuan' => 'Tablet',
            'stok' => 2,
            'stok_minimum' => 5,
        ]);

        Obat::create([
            'kode_obat' => 'OBT-002',
            'nama_obat' => 'Amoxicillin',
            'satuan' => 'Kapsul',
            'stok' => 50,
            'stok_minimum' => 5,
        ]);

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee('Paracetamol')
            ->assertDontSee('Amoxicillin')
            ->assertViewHas('statistik', function (array $statistik): bool {
                return $statistik['total_obat'] === 2
                    && $statistik['stok_menipis'] === 1;
            });
    }
}
