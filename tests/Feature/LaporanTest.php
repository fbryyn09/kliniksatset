<?php

namespace Tests\Feature;

use App\Enums\StatusKunjungan;
use App\Enums\StatusTagihan;
use App\Models\Kunjungan;
use App\Models\LogAktivitas;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_report_summary(): void
    {
        $admin = User::factory()->admin()->create();
        $kunjungan = Kunjungan::factory()->create([
            'tanggal_kunjungan' => today()->toDateString(),
            'status_kunjungan' => StatusKunjungan::Selesai->value,
        ]);

        $this->buatTagihanLunas($kunjungan, $admin, 75000);

        $response = $this->actingAs($admin)->get(route('laporan.index'));

        $response->assertOk();
        $response->assertSee('Laporan Klinik');

        $laporan = $response->viewData('laporan');

        $this->assertSame(1, $laporan['total_kunjungan']);
        $this->assertSame(1, $laporan['kunjungan_efektif']);
        $this->assertSame(75000.0, $laporan['total_tagihan']);
        $this->assertSame(75000.0, $laporan['total_dibayar']);
        $this->assertSame(0.0, $laporan['sisa_tagihan']);
    }

    public function test_report_can_be_filtered_by_period_and_doctor(): void
    {
        $admin = User::factory()->admin()->create();

        $kunjunganDokterSatu = Kunjungan::factory()->create([
            'tanggal_kunjungan' => today()->toDateString(),
        ]);

        $kunjunganDokterDua = Kunjungan::factory()->create([
            'tanggal_kunjungan' => today()->subDays(10)->toDateString(),
        ]);

        $response = $this->actingAs($admin)->get(route('laporan.index', [
            'dari' => today()->toDateString(),
            'sampai' => today()->toDateString(),
            'dokter_id' => $kunjunganDokterSatu->dokter_id,
        ]));

        $response->assertOk();

        $laporan = $response->viewData('laporan');
        $perDokter = $response->viewData('perDokter');

        $this->assertSame(1, $laporan['total_kunjungan']);
        $this->assertCount(1, $perDokter);
        $this->assertSame(
            $kunjunganDokterSatu->dokter->pengguna->nama_pengguna,
            $perDokter->first()->nama_dokter
        );

        $this->assertNotSame($kunjunganDokterDua->dokter_id, $kunjunganDokterSatu->dokter_id);
    }

    public function test_report_rejects_invalid_period(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('laporan.index', [
                'dari' => today()->toDateString(),
                'sampai' => today()->subDay()->toDateString(),
            ]))
            ->assertSessionHasErrors('sampai');
    }

    public function test_admin_can_export_reports_as_csv(): void
    {
        $admin = User::factory()->admin()->create();
        $kunjungan = Kunjungan::factory()->create([
            'tanggal_kunjungan' => today()->toDateString(),
            'status_kunjungan' => StatusKunjungan::Selesai->value,
        ]);

        $tagihan = $this->buatTagihanLunas($kunjungan, $admin, 50000);

        $this->assertInstanceOf(Tagihan::class, $tagihan);

        $response = $this->actingAs($admin)->get(route('laporan.export', [
            'dari' => today()->toDateString(),
            'sampai' => today()->toDateString(),
            'jenis' => 'kunjungan',
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $isi = $response->streamedContent();

        $this->assertStringContainsString('Laporan Kunjungan Harian', $isi);
        $this->assertStringContainsString('Total Kunjungan', $isi);
        $this->assertStringContainsString(today()->toDateString(), $isi);

        $this->actingAs($admin)
            ->get(route('laporan.export', [
                'dari' => today()->toDateString(),
                'sampai' => today()->toDateString(),
                'jenis' => 'pendapatan',
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_export_requires_supported_report_type(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('laporan.export', ['jenis' => 'tidak-valid']))
            ->assertSessionHasErrors('jenis');
    }

    public function test_admin_can_view_and_filter_activity_log(): void
    {
        $admin = User::factory()->admin()->create();

        LogAktivitas::create([
            'pengguna_id' => $admin->id,
            'aktivitas' => 'pasien_dibuat',
            'deskripsi' => 'Menambahkan pasien Budi Santoso.',
            'status' => 'berhasil',
        ]);

        LogAktivitas::create([
            'pengguna_id' => $admin->id,
            'aktivitas' => 'login_gagal',
            'deskripsi' => 'Percobaan login gagal.',
            'status' => 'gagal',
        ]);

        $response = $this->actingAs($admin)->get(route('laporan.log'));

        $response->assertOk();
        $response->assertSee('Jejak Audit Sistem');
        $response->assertSee('Menambahkan pasien Budi Santoso.');
        $response->assertSee('Percobaan login gagal.');

        $filtered = $this->actingAs($admin)->get(route('laporan.log', [
            'q' => 'Budi',
            'status' => 'berhasil',
        ]));

        $filtered->assertOk();
        $filtered->assertSee('Menambahkan pasien Budi Santoso.');
        $filtered->assertDontSee('Percobaan login gagal.');
    }

    public function test_creating_patient_writes_audit_log(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('pasien.store'), [
                'nik' => '3201010101010009',
                'nama_pasien' => 'Pasien Audit',
                'tanggal_lahir' => '1995-05-05',
                'jenis_kelamin' => 'P',
                'nomor_telepon' => '081200000009',
                'alamat' => 'Jl. Audit No. 9',
            ])
            ->assertRedirect(route('pasien.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('log_aktivitas', [
            'pengguna_id' => $admin->id,
            'aktivitas' => 'pasien_dibuat',
            'status' => 'berhasil',
        ]);
    }

    public function test_non_admin_cannot_access_report_and_audit_pages(): void
    {
        $dokter = User::factory()->dokter()->create();
        $petugas = User::factory()->petugas()->create();

        foreach ([$dokter, $petugas] as $pengguna) {
            $this->actingAs($pengguna)->get(route('laporan.index'))->assertForbidden();
            $this->actingAs($pengguna)->get(route('laporan.log'))->assertForbidden();
            $this->actingAs($pengguna)->get(route('laporan.export', ['jenis' => 'kunjungan']))->assertForbidden();
        }
    }

    private function buatTagihanLunas(Kunjungan $kunjungan, User $petugas, float $nominal): Tagihan
    {
        $tagihan = Tagihan::create([
            'kunjungan_id' => $kunjungan->id,
            'nomor_tagihan' => 'INV-LAPORAN-'.$kunjungan->id,
            'biaya_pemeriksaan' => $nominal,
            'biaya_obat' => 0,
            'biaya_tindakan' => 0,
            'biaya_lainnya' => 0,
            'total_tagihan' => $nominal,
            'status_tagihan' => StatusTagihan::Lunas->value,
        ]);

        Pembayaran::create([
            'tagihan_id' => $tagihan->id,
            'pengguna_id' => $petugas->id,
            'nomor_pembayaran' => 'PAY-LAPORAN-'.$tagihan->id,
            'jumlah_bayar' => $nominal,
            'metode_pembayaran' => 'tunai',
            'tanggal_pembayaran' => Carbon::now(),
        ]);

        return $tagihan;
    }
}
