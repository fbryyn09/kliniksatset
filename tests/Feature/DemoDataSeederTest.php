<?php

namespace Tests\Feature;

use App\Models\DetailResep;
use App\Models\Dokter;
use App\Models\JadwalDokter;
use App\Models\Kunjungan;
use App\Models\LogAktivitas;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\Pembayaran;
use App\Models\PendaftaranOnline;
use App\Models\RekamMedis;
use App\Models\Resep;
use App\Models\Tagihan;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_mengisi_data_operasional(): void
    {
        $this->seed(DemoDataSeeder::class);

        $this->assertSame(10, Pasien::count());
        $this->assertSame(3, Dokter::count());
        $this->assertSame(18, JadwalDokter::count());
        $this->assertSame(10, Obat::count());
        $this->assertSame(26, Kunjungan::count());
        $this->assertSame(20, RekamMedis::count());
        $this->assertSame(20, Resep::count());
        $this->assertGreaterThanOrEqual(40, DetailResep::count());
        $this->assertSame(20, Tagihan::count());
        $this->assertSame(17, Pembayaran::count());
        $this->assertSame(5, PendaftaranOnline::count());
        $this->assertGreaterThanOrEqual(20, LogAktivitas::count());

        $this->assertSame(2, Obat::whereColumn('stok', '<=', 'stok_minimum')->count());
        $this->assertSame(4, Kunjungan::whereDate('tanggal_kunjungan', today())
            ->whereIn('status_kunjungan', ['menunggu', 'dipanggil', 'diperiksa'])
            ->count());
    }

    public function test_demo_seeder_aman_dijalankan_ulang(): void
    {
        $this->seed(DemoDataSeeder::class);

        $jumlahAwal = [
            Pasien::count(),
            Kunjungan::count(),
            Resep::count(),
            Tagihan::count(),
            Pembayaran::count(),
            PendaftaranOnline::count(),
        ];

        $this->seed(DemoDataSeeder::class);

        $this->assertSame($jumlahAwal, [
            Pasien::count(),
            Kunjungan::count(),
            Resep::count(),
            Tagihan::count(),
            Pembayaran::count(),
            PendaftaranOnline::count(),
        ]);
    }

    public function test_dashboard_dan_laporan_menampilkan_data_demo(): void
    {
        $this->seed(DemoDataSeeder::class);

        $admin = User::where('email', 'admin@klinik.com')->firstOrFail();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Maya Sari')
            ->assertSee('Agus Setiawan');

        $this->actingAs($admin)
            ->get('/laporan')
            ->assertOk()
            ->assertSee('drg. Budi Santoso');

        $this->actingAs($admin)
            ->get('/laporan/log-aktivitas')
            ->assertOk()
            ->assertSee('Masuk ke sistem untuk demo.');
    }

    public function test_dashboard_petugas_dan_dokter_menampilkan_data_demo(): void
    {
        $this->seed(DemoDataSeeder::class);

        $petugas = User::where('email', 'petugas@klinik.com')->firstOrFail();
        $dokter = User::where('email', 'dokter@klinik.com')->firstOrFail();

        $this->actingAs($petugas)
            ->get('/petugas/dashboard')
            ->assertOk();

        $this->actingAs($dokter)
            ->get('/dokter/dashboard')
            ->assertOk();
    }
}
