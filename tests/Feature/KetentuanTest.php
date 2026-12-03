<?php

namespace Tests\Feature;

use App\Models\Dokter;
use App\Models\JadwalDokter;
use App\Models\PendaftaranOnline;
use App\Models\PersetujuanKetentuan;
use App\Models\User;
use App\Models\UserSession;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class KetentuanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ketentuan.versi' => '2026-11-18',
            'ketentuan.wajib.login_web' => true,
            'ketentuan.wajib.login_api' => true,
            'ketentuan.wajib.pendaftaran' => true,
        ]);
    }

    public function test_halaman_ketentuan_dapat_diakses_tamu(): void
    {
        $this->get(route('ketentuan.show'))
            ->assertOk()
            ->assertSee('Syarat dan Ketentuan')
            ->assertSee('2026-11-18');
    }

    public function test_login_web_wajib_menyetujui_ketentuan(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertSessionHasErrors('setuju_ketentuan');

        $this->assertGuest();
        $this->assertDatabaseCount('persetujuan_ketentuan', 0);
    }

    public function test_login_web_mencatat_persetujuan_saat_berhasil(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin.ketentuan@klinik.test',
        ]);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
            'setuju_ketentuan' => '1',
            'versi_ketentuan' => '2026-11-18',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('persetujuan_ketentuan', [
            'jenis' => 'login_web',
            'versi' => '2026-11-18',
            'pengguna_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'ketentuan_diterima',
            'pengguna_id' => $admin->id,
        ]);
    }

    public function test_login_web_menolak_versi_ketentuan_tidak_cocok(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
            'setuju_ketentuan' => '1',
            'versi_ketentuan' => '2000-01-01',
        ])->assertSessionHasErrors('versi_ketentuan');

        $this->assertGuest();
        $this->assertDatabaseCount('persetujuan_ketentuan', 0);
    }

    public function test_login_web_dua_faktor_mencatat_persetujuan_setelah_verifikasi(): void
    {
        Mail::fake();

        $this->partialMock(TwoFactorService::class, function ($mock) {
            $mock->shouldReceive('buatKodeOtp')->andReturn('123456');
        });

        $admin = User::factory()->admin()->duaFaktor()->create();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
            'setuju_ketentuan' => '1',
            'versi_ketentuan' => '2026-11-18',
        ])->assertRedirect(route('two-factor.otp'));

        $this->assertDatabaseMissing('persetujuan_ketentuan', [
            'pengguna_id' => $admin->id,
            'jenis' => 'login_web',
        ]);

        $session = UserSession::query()
            ->where('user_id', $admin->id)
            ->latest('id')
            ->firstOrFail();

        $this->post(URL::temporarySignedRoute(
            'two-factor.proses-konfirmasi-sesi',
            $session->expires_at,
            ['token' => $session->session_reference]
        ), ['aksi' => 'ya'])->assertRedirect(route('two-factor.otp'));

        $this->post(route('two-factor.verifikasi-otp'), [
            'kode' => '123456',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('persetujuan_ketentuan', [
            'jenis' => 'login_web',
            'versi' => '2026-11-18',
            'pengguna_id' => $admin->id,
        ]);
    }

    public function test_login_api_wajib_menyetujui_ketentuan(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('data.terms_required', true)
            ->assertJsonPath('data.versi', '2026-11-18');

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseCount('persetujuan_ketentuan', 0);
    }

    public function test_login_api_mencatat_persetujuan_saat_berhasil(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email,
            'password' => 'password',
            'setuju_tos' => true,
            'versi_ketentuan' => '2026-11-18',
            'nama_perangkat' => 'tes-ketentuan',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('persetujuan_ketentuan', [
            'jenis' => 'login_api',
            'versi' => '2026-11-18',
            'pengguna_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'ketentuan_diterima',
            'pengguna_id' => $admin->id,
        ]);
    }

    public function test_endpoint_api_dapat_mencatat_persetujuan_untuk_token_aktif(): void
    {
        config(['ketentuan.wajib.login_api' => false]);
        $admin = User::factory()->admin()->create();
        $token = $admin->createToken('tes')->plainTextToken;
        config(['ketentuan.wajib.login_api' => true]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/ketentuan/terima', [
                'setuju_tos' => true,
                'versi_ketentuan' => '2026-11-18',
            ])->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('persetujuan_ketentuan', [
            'jenis' => 'login_api',
            'versi' => '2026-11-18',
            'pengguna_id' => $admin->id,
        ]);
    }

    public function test_pendaftaran_online_web_wajib_menyetujui_ketentuan(): void
    {
        $tanggal = today()->addDay();
        [$dokter] = $this->buatDokterDenganJadwal($tanggal);

        $this->post(route('pendaftaran-online.store'), $this->dataPendaftaran($dokter, $tanggal))
            ->assertSessionHasErrors('setuju_ketentuan');

        $this->assertDatabaseCount('pendaftaran_online', 0);
        $this->assertDatabaseCount('persetujuan_ketentuan', 0);
    }

    public function test_pendaftaran_online_web_mencatat_persetujuan_bersama_pendaftaran(): void
    {
        $tanggal = today()->addDay();
        [$dokter] = $this->buatDokterDenganJadwal($tanggal);

        $this->post(route('pendaftaran-online.store'), array_merge(
            $this->dataPendaftaran($dokter, $tanggal),
            [
                'setuju_ketentuan' => '1',
                'versi_ketentuan' => '2026-11-18',
            ]
        ))->assertSessionHas('success');

        $pendaftaran = PendaftaranOnline::firstOrFail();

        $this->assertDatabaseHas('persetujuan_ketentuan', [
            'jenis' => 'pendaftaran_online',
            'versi' => '2026-11-18',
            'pendaftaran_id' => $pendaftaran->id,
        ]);
        $this->assertSame(1, PersetujuanKetentuan::where('pendaftaran_id', $pendaftaran->id)->count());
    }

    public function test_pendaftaran_online_api_wajib_menyetujui_ketentuan(): void
    {
        $tanggal = today()->addDay();
        [$dokter] = $this->buatDokterDenganJadwal($tanggal);

        $this->postJson('/api/v1/pendaftaran-online', $this->dataPendaftaran($dokter, $tanggal))
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('pendaftaran_online', 0);
    }

    public function test_pendaftaran_online_api_mencatat_persetujuan(): void
    {
        $tanggal = today()->addDay();
        [$dokter] = $this->buatDokterDenganJadwal($tanggal);

        $this->postJson('/api/v1/pendaftaran-online', array_merge(
            $this->dataPendaftaran($dokter, $tanggal),
            [
                'setuju_ketentuan' => true,
                'versi_ketentuan' => '2026-11-18',
            ]
        ))->assertStatus(201)
            ->assertJsonPath('success', true);

        $pendaftaran = PendaftaranOnline::firstOrFail();

        $this->assertDatabaseHas('persetujuan_ketentuan', [
            'jenis' => 'pendaftaran_online',
            'versi' => '2026-11-18',
            'pendaftaran_id' => $pendaftaran->id,
        ]);
    }

    /**
     * @return array{0: Dokter, 1: JadwalDokter}
     */
    private function buatDokterDenganJadwal(Carbon $tanggal, int $kuota = 10): array
    {
        $pengguna = User::factory()->dokter()->create();
        $dokter = Dokter::factory()->forUser($pengguna)->create();

        $jadwal = JadwalDokter::factory()->create([
            'dokter_id' => $dokter->id,
            'hari' => $this->namaHari($tanggal),
            'kuota_pasien' => $kuota,
            'status_aktif' => true,
        ]);

        return [$dokter, $jadwal];
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function dataPendaftaran(Dokter $dokter, Carbon $tanggal, array $override = []): array
    {
        return array_merge([
            'nik' => '3201010101010099',
            'nama_pasien' => 'Pasien Ketentuan',
            'tanggal_lahir' => '1992-02-02',
            'jenis_kelamin' => 'L',
            'nomor_telepon' => '081234567899',
            'alamat' => 'Jl. Ketentuan No. 1',
            'dokter_id' => $dokter->id,
            'tanggal_kunjungan' => $tanggal->toDateString(),
            'keluhan_awal' => 'Demam.',
        ], $override);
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
