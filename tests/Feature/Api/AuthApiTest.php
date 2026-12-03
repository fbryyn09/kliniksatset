<?php

namespace Tests\Feature\Api;

use App\Models\EmailOtp;
use App\Models\User;
use App\Models\UserSession;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengguna_dapat_login_dan_menerima_token_sanctum(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin.api@klinik.test',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin.api@klinik.test',
            'password' => 'password',
            'nama_perangkat' => 'bruno-test',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Login berhasil.')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.pengguna.email', 'admin.api@klinik.test')
            ->assertJsonStructure([
                'data' => ['token', 'expires_at', 'two_factor_aktif', 'pengguna'],
            ]);

        $this->assertNotEmpty($response->json('data.token'));

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $admin->id,
            'name' => 'bruno-test',
        ]);
    }

    public function test_login_menolak_password_salah(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin.api@klinik.test',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin.api@klinik.test',
            'password' => 'password-salah',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['message', 'errors' => ['email']]);
    }

    public function test_login_menolak_akun_nonaktif(): void
    {
        User::factory()->admin()->nonaktif()->create([
            'email' => 'nonaktif.api@klinik.test',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'nonaktif.api@klinik.test',
            'password' => 'password',
        ])->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    public function test_endpoint_terlindungi_membutuhkan_token(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath(
                'message',
                'Anda belum terautentikasi. Silakan login terlebih dahulu.'
            );

        $this->getJson('/api/v1/pasien')->assertStatus(401);
    }

    public function test_pengguna_dapat_melihat_profil_dengan_token(): void
    {
        $petugas = User::factory()->petugas()->create([
            'email' => 'petugas.api@klinik.test',
        ]);

        $token = $this->tokenUntuk($petugas);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email', 'petugas.api@klinik.test')
            ->assertJsonPath('data.peran.nama_peran', 'petugas_klinik');
    }

    public function test_logout_mencabut_token_yang_dipakai(): void
    {
        $admin = User::factory()->admin()->create();
        $token = $this->tokenUntuk($admin);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Guard Sanctum menyimpan pengguna pada instance aplikasi; bersihkan
        // agar permintaan berikutnya benar-benar memakai token yang tersisa.
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    public function test_login_akun_2fa_meminta_dan_memverifikasi_otp_email(): void
    {
        Mail::fake();

        $this->partialMock(TwoFactorService::class, function ($mock) {
            $mock->shouldReceive('buatKodeOtp')->andReturn('123456');
        });

        User::factory()->admin()->duaFaktor()->create([
            'email' => 'dua-faktor.api@klinik.test',
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'dua-faktor.api@klinik.test',
            'password' => 'password',
        ]);

        $login->assertStatus(423)
            ->assertJsonPath('data.session_confirmation_required', true)
            ->assertJsonStructure(['data' => ['session_reference']]);

        $sessionReference = (string) $login->json('data.session_reference');

        $this->assertDatabaseMissing('email_otps', [
            'email' => 'dua-faktor.api@klinik.test',
            'purpose' => EmailOtp::PURPOSE_LOGIN,
        ]);

        $this->konfirmasiSesiDariEmail(
            UserSession::where('session_reference', $sessionReference)->firstOrFail()
        );

        $this->postJson('/api/v1/auth/verifikasi-otp', [
            'email' => 'dua-faktor.api@klinik.test',
            'kode' => '000000',
            'session_reference' => $sessionReference,
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->postJson('/api/v1/auth/verifikasi-otp', [
            'email' => 'dua-faktor.api@klinik.test',
            'kode' => '123456',
            'session_reference' => $sessionReference,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.two_factor_aktif', true)
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_otp_aktivasi_2fa_tidak_dapat_diverifikasi_sebagai_otp_login_api(): void
    {
        Mail::fake();

        $this->partialMock(TwoFactorService::class, function ($mock) {
            $mock->shouldReceive('buatKodeOtp')->andReturn('123456');
        });

        $pengguna = User::factory()->admin()->duaFaktor()->create([
            'email' => 'purpose.api@klinik.test',
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'purpose.api@klinik.test',
            'password' => 'password',
        ]);

        $sessionReference = (string) $login->json('data.session_reference');

        $this->konfirmasiSesiDariEmail(
            UserSession::where('session_reference', $sessionReference)->firstOrFail()
        );

        EmailOtp::create([
            'email' => $pengguna->email,
            'purpose' => EmailOtp::PURPOSE_2FA_ACTIVATION,
            'user_id' => $pengguna->id,
            'otp_hash' => Hash::make('999999'),
            'expires_at' => now()->addMinutes(5),
            'ip_address' => '127.0.0.1',
        ]);

        $this->postJson('/api/v1/auth/verifikasi-otp', [
            'email' => 'purpose.api@klinik.test',
            'kode' => '999999',
            'session_reference' => $sessionReference,
        ])->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_percobaan_otp_salah_api_kumulatif_dan_mengunci_akun(): void
    {
        Mail::fake();

        $this->partialMock(TwoFactorService::class, function ($mock) {
            $mock->shouldReceive('buatKodeOtp')->andReturn('123456');
        });

        $pengguna = User::factory()->admin()->duaFaktor()->create([
            'email' => 'kumulatif.api@klinik.test',
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'kumulatif.api@klinik.test',
            'password' => 'password',
        ]);

        $sessionReference = (string) $login->json('data.session_reference');

        $this->konfirmasiSesiDariEmail(
            UserSession::where('session_reference', $sessionReference)->firstOrFail()
        );

        for ($i = 1; $i <= 4; $i++) {
            $this->postJson('/api/v1/auth/verifikasi-otp', [
                'email' => 'kumulatif.api@klinik.test',
                'kode' => '000000',
                'session_reference' => $sessionReference,
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/verifikasi-otp', [
            'email' => 'kumulatif.api@klinik.test',
            'kode' => '000000',
            'session_reference' => $sessionReference,
        ])->assertStatus(423);

        $this->assertNotNull($pengguna->refresh()->terkunci_sampai);

        $this->postJson('/api/v1/auth/verifikasi-otp', [
            'email' => 'kumulatif.api@klinik.test',
            'kode' => '123456',
            'session_reference' => $sessionReference,
        ])->assertStatus(423);
    }

    public function test_login_api_meminta_konfirmasi_sesi_saat_ada_sesi_lain(): void
    {
        Mail::fake();

        $this->partialMock(TwoFactorService::class, function ($mock) {
            $mock->shouldReceive('buatKodeOtp')->andReturn('123456');
        });

        $admin = User::factory()->admin()->duaFaktor()->create([
            'email' => 'sesi-baru.api@klinik.test',
        ]);

        UserSession::create([
            'user_id' => $admin->id,
            'session_type' => 'api',
            'session_reference' => 'sesi-api-lama',
            'ip_address' => '10.0.0.1',
            'user_agent' => 'perangkat-lama',
            'device_info' => 'Desktop',
            'is_confirmed' => true,
            'confirmed_at' => now(),
            'expires_at' => now()->addDay(),
            'last_activity' => now(),
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'sesi-baru.api@klinik.test',
            'password' => 'password',
        ]);

        $login->assertStatus(423)
            ->assertJsonPath('data.session_confirmation_required', true);

        $sessionReference = (string) $login->json('data.session_reference');
        $session = UserSession::where('session_reference', $sessionReference)->firstOrFail();

        $urlKonfirmasi = URL::temporarySignedRoute(
            'two-factor.proses-konfirmasi-sesi',
            $session->expires_at,
            ['token' => $session->session_reference]
        );

        $this->get(URL::temporarySignedRoute(
            'two-factor.konfirmasi-sesi',
            $session->expires_at,
            ['token' => $session->session_reference]
        ))->assertOk()->assertSee('Apakah ini Anda?');

        $this->post($urlKonfirmasi, ['aksi' => 'ya'])
            ->assertOk()
            ->assertSee('Sesi Login Dikonfirmasi');

        $this->postJson('/api/v1/auth/verifikasi-otp', [
            'email' => 'sesi-baru.api@klinik.test',
            'kode' => '123456',
            'session_reference' => $sessionReference,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_dokter_tidak_dapat_mengakses_endpoint_admin(): void
    {
        $dokter = User::factory()->dokter()->create();

        $token = $this->tokenUntuk($dokter);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/pasien')
            ->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath(
                'message',
                'Anda tidak memiliki hak akses ke sumber daya ini.'
            );
    }

    public function test_pengguna_wajib_ganti_password_dibatasi_ke_endpoint_password(): void
    {
        $petugas = User::factory()->petugas()->create([
            'email' => 'wajib-ganti.api@klinik.test',
            'must_change_password' => true,
        ]);

        $token = $this->tokenUntuk($petugas);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/tokens')
            ->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Anda wajib mengganti password sebelum melanjutkan.');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/v1/auth/password', [
                'password_lama' => 'password',
                'password' => 'PasswordBaruKlinik123!',
                'password_confirmation' => 'PasswordBaruKlinik123!',
            ])
            ->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/tokens')
            ->assertOk();
    }

    public function test_endpoint_konfirmasi_sesi_api_tidak_tersedia(): void
    {
        $this->postJson('/api/v1/auth/konfirmasi-sesi', [
            'token' => 'token-palsu',
            'aksi' => 'ya',
        ])->assertNotFound();
    }

    public function test_pengguna_dapat_mengganti_password_sendiri(): void
    {
        $petugas = User::factory()->petugas()->create([
            'email' => 'ganti-password.api@klinik.test',
        ]);

        $token = $this->tokenUntuk($petugas);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/v1/auth/password', [
                'password_lama' => 'password',
                'password' => 'PasswordBaruKlinik123!',
                'password_confirmation' => 'PasswordBaruKlinik123!',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue(Hash::check(
            'PasswordBaruKlinik123!',
            $petugas->refresh()->password
        ));

        $this->postJson('/api/v1/auth/login', [
            'email' => 'ganti-password.api@klinik.test',
            'password' => 'PasswordBaruKlinik123!',
        ])->assertOk();
    }

    private function konfirmasiSesiDariEmail(UserSession $session): void
    {
        $this->post(URL::temporarySignedRoute(
            'two-factor.proses-konfirmasi-sesi',
            $session->expires_at,
            ['token' => $session->session_reference]
        ), ['aksi' => 'ya'])->assertOk();
    }

    private function tokenUntuk(User $pengguna): string
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $pengguna->email,
            'password' => 'password',
            'nama_perangkat' => 'tes-phpunit',
        ]);

        $response->assertOk();

        return (string) $response->json('data.token');
    }
}
