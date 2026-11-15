<?php

namespace Tests\Feature\Api;

use App\Models\Dokter;
use App\Models\JadwalDokter;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\PendaftaranOnline;
use App\Models\Peran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AlurKlinikApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_alur_pendaftaran_online_sampai_pembayaran_melalui_api(): void
    {
        $tanggal = today();

        [$dokterPengguna, $dokter] = $this->buatDokterDenganJadwal($tanggal);
        $obat = Obat::factory()->stok(20)->create([
            'nama_obat' => 'Paracetamol API 500 mg',
            'harga_jual' => 2000,
            'status_aktif' => true,
        ]);

        $jadwal = $this->getJson('/api/v1/pendaftaran-online/jadwal?'.http_build_query([
            'tanggal_kunjungan' => $tanggal->toDateString(),
        ]));

        $jadwal->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.dokter_id', $dokter->id)
            ->assertJsonPath('data.0.sisa_kuota', 10);

        $this->getJson('/api/v1/pendaftaran-online/cek-pasien?nik=3201010101010031')
            ->assertOk()
            ->assertJsonPath('data.ditemukan', false);

        $pendaftaran = $this->postJson('/api/v1/pendaftaran-online', [
            'nik' => '3201010101010031',
            'nama_pasien' => 'Pasien Alur API',
            'tanggal_lahir' => '1993-03-03',
            'jenis_kelamin' => 'L',
            'nomor_telepon' => '081234567841',
            'alamat' => 'Jl. Alur API No. 41',
            'dokter_id' => $dokter->id,
            'tanggal_kunjungan' => $tanggal->toDateString(),
            'keluhan_awal' => 'Demam dan batuk.',
        ]);

        $pendaftaran->assertCreated()
            ->assertJsonPath('data.status_pendaftaran', 'menunggu_verifikasi');

        $pendaftaranId = (int) $pendaftaran->json('data.id');

        $this->getJson('/api/v1/pendaftaran-online/status?'.http_build_query([
            'nik' => '3201010101010031',
            'tanggal_lahir' => '1993-03-03',
        ]))->assertOk()
            ->assertJsonPath('data.0.status_pendaftaran', 'menunggu_verifikasi');

        $petugas = User::factory()->petugas()->create();

        Sanctum::actingAs($petugas);

        $this->getJson('/api/v1/pendaftaran-online')
            ->assertOk()
            ->assertJsonPath('meta.ringkasan.menunggu_verifikasi', 1);

        $this->postJson('/api/v1/pendaftaran-online/'.$pendaftaranId.'/terima')
            ->assertOk()
            ->assertJsonPath('data.status_pendaftaran', 'diterima');

        $konversi = $this->postJson('/api/v1/pendaftaran-online/'.$pendaftaranId.'/konversi');

        $konversi->assertCreated()
            ->assertJsonPath('data.pendaftaran.status_pendaftaran', 'hadir')
            ->assertJsonPath('data.kunjungan.status_kunjungan', 'menunggu');

        $kunjunganId = (int) $konversi->json('data.kunjungan.id');

        $this->assertDatabaseHas('kunjungan', [
            'id' => $kunjunganId,
            'asal_pendaftaran' => 'online',
            'dokter_id' => $dokter->id,
        ]);

        Sanctum::actingAs($dokterPengguna);

        $this->getJson('/api/v1/dokter/antrean')
            ->assertOk()
            ->assertJsonPath('data.0.id', $kunjunganId);

        $this->postJson('/api/v1/dokter/kunjungan/'.$kunjunganId.'/rekam-medis', [
            'keluhan' => 'Demam sejak dua hari.',
            'hasil_pemeriksaan' => 'Suhu 38 derajat, faring hiperemis.',
            'berat_badan' => 60,
            'tinggi_badan' => 170,
            'suhu_tubuh' => 38,
            'tekanan_darah' => '120/80',
            'diagnosis' => 'ISPA',
            'catatan_dokter' => 'Istirahat cukup dan banyak minum.',
        ])->assertCreated()
            ->assertJsonPath('data.diagnosis', 'ISPA');

        $resep = $this->postJson('/api/v1/dokter/kunjungan/'.$kunjunganId.'/resep', [
            'catatan_resep' => 'Diminum setelah makan.',
            'items' => [
                [
                    'obat_id' => $obat->id,
                    'jumlah' => 10,
                    'dosis' => '3x1',
                    'aturan_pakai' => 'Sesudah makan',
                ],
            ],
        ]);

        $resep->assertCreated()
            ->assertJsonPath('data.status_resep', 'menunggu');

        $resepId = (int) $resep->json('data.id');

        Sanctum::actingAs($petugas);

        $this->getJson('/api/v1/farmasi')
            ->assertOk()
            ->assertJsonPath('meta.ringkasan.menunggu', 1);

        $this->postJson('/api/v1/farmasi/'.$resepId.'/siapkan')
            ->assertOk()
            ->assertJsonPath('data.status_resep', 'disiapkan');

        $this->postJson('/api/v1/farmasi/'.$resepId.'/serahkan')
            ->assertOk()
            ->assertJsonPath('data.status_resep', 'diserahkan');

        $this->assertSame(10, $obat->refresh()->stok);

        $this->getJson('/api/v1/tagihan/kunjungan-tersedia')
            ->assertOk()
            ->assertJsonPath('data.0.id', $kunjunganId);

        $tagihan = $this->postJson('/api/v1/tagihan', [
            'kunjungan_id' => $kunjunganId,
            'biaya_pemeriksaan' => 50000,
            'biaya_tindakan' => 10000,
        ]);

        $tagihan->assertCreated()
            ->assertJsonPath('data.status_tagihan', 'belum_bayar');

        $tagihanId = (int) $tagihan->json('data.id');

        $this->assertEquals(80000, (float) $tagihan->json('data.total_tagihan'));

        $pembayaran = $this->postJson('/api/v1/tagihan/'.$tagihanId.'/bayar', [
            'jumlah_bayar' => 80000,
            'metode_pembayaran' => 'tunai',
        ]);

        $pembayaran->assertCreated()
            ->assertJsonPath('data.tagihan.status_tagihan', 'lunas');

        $this->getJson('/api/v1/tagihan/'.$tagihanId.'/pembayaran')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $admin = User::factory()->admin()->create();

        Sanctum::actingAs($admin);

        $laporan = $this->getJson('/api/v1/laporan?'.http_build_query([
            'dari' => today()->toDateString(),
            'sampai' => today()->toDateString(),
        ]));

        $laporan->assertOk()
            ->assertJsonPath('data.ringkasan.total_kunjungan', 1)
            ->assertJsonPath('data.ringkasan.total_dibayar', 80000)
            ->assertJsonCount(1, 'data.obat_terlaris');

        $export = $this->get('/api/v1/laporan/export?'.http_build_query([
            'dari' => today()->toDateString(),
            'sampai' => today()->toDateString(),
            'jenis' => 'kunjungan',
        ]));

        $export->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $isi = $export->streamedContent();

        $this->assertStringContainsString('Laporan Kunjungan Harian', $isi);

        $this->getJson('/api/v1/log-aktivitas')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['meta' => ['ringkasan']]);

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.statistik.kunjungan_selesai', 1);
    }

    public function test_super_admin_dapat_mengelola_akun_pengguna_melalui_api(): void
    {
        Peran::firstOrCreate(['nama_peran' => 'petugas_klinik']);

        Sanctum::actingAs(User::factory()->superAdmin()->create());

        $store = $this->postJson('/api/v1/pengguna', [
            'nama_pengguna' => 'Petugas API Baru',
            'email' => 'petugas.api.baru@klinik.test',
            'peran' => 'petugas_klinik',
            'password' => 'PetugasBaru123!',
            'password_confirmation' => 'PetugasBaru123!',
        ]);

        $store->assertCreated()
            ->assertJsonPath('data.peran.nama_peran', 'petugas_klinik')
            ->assertJsonPath('data.status_aktif', true);

        $penggunaId = (int) $store->json('data.id');

        $this->getJson('/api/v1/pengguna?q=Petugas API Baru')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->patchJson('/api/v1/pengguna/'.$penggunaId.'/status')
            ->assertOk()
            ->assertJsonPath('data.status_aktif', false);

        $this->patchJson('/api/v1/pengguna/'.$penggunaId.'/status')
            ->assertOk()
            ->assertJsonPath('data.status_aktif', true);

        $this->postJson('/api/v1/pengguna/'.$penggunaId.'/reset-password')
            ->assertOk()
            ->assertJsonStructure(['data' => ['email', 'password_sementara']]);

        $this->postJson('/api/v1/pengguna/'.$penggunaId.'/reset-2fa')
            ->assertOk()
            ->assertJsonPath('data.two_factor_aktif', false);

        $this->getJson('/api/v1/peran')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_petugas_dapat_menolak_pendaftaran_online(): void
    {
        $tanggal = today()->addDay();
        [, $dokter] = $this->buatDokterDenganJadwal($tanggal);

        $pendaftaran = PendaftaranOnline::create([
            'nik' => '3201010101010051',
            'nama_pasien' => 'Pendaftar Ditolak',
            'tanggal_lahir' => '1994-04-04',
            'jenis_kelamin' => 'P',
            'nomor_telepon' => '081234567851',
            'alamat' => 'Jl. Tolak No. 51',
            'dokter_id' => $dokter->id,
            'tanggal_kunjungan' => $tanggal->toDateString(),
            'status_pendaftaran' => 'menunggu_verifikasi',
        ]);

        Sanctum::actingAs(User::factory()->petugas()->create());

        $this->postJson('/api/v1/pendaftaran-online/'.$pendaftaran->id.'/tolak', [
            'alasan_penolakan' => 'Jadwal dokter sudah penuh.',
        ])->assertOk()
            ->assertJsonPath('data.status_pendaftaran', 'ditolak')
            ->assertJsonPath('data.alasan_penolakan', 'Jadwal dokter sudah penuh.');

        $this->assertSame(0, Kunjungan::count());
    }

    /**
     * @return array{0: User, 1: Dokter}
     */
    private function buatDokterDenganJadwal(Carbon $tanggal, int $kuota = 10): array
    {
        $pengguna = User::factory()->dokter()->create();
        $dokter = Dokter::factory()->forUser($pengguna)->create();

        JadwalDokter::factory()->create([
            'dokter_id' => $dokter->id,
            'hari' => $this->namaHari($tanggal),
            'kuota_pasien' => $kuota,
            'status_aktif' => true,
        ]);

        return [$pengguna, $dokter];
    }

    private function namaHari(Carbon $tanggal): string
    {
        return [
            1 => 'senin',
            2 => 'selasa',
            3 => 'rabu',
            4 => 'kamis',
            5 => 'jumat',
            6 => 'sabtu',
            7 => 'minggu',
        ][$tanggal->dayOfWeekIso];
    }
}
