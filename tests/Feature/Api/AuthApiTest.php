<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

    public function test_login_akun_2fa_meminta_dan_memverifikasi_kode_totp(): void
    {
        $secret = 'JBSWY3DPEHPK3PXP';

        User::factory()->admin()->duaFaktor($secret)->create([
            'email' => 'dua-faktor.api@klinik.test',
        ]);

        $tanpaKode = $this->postJson('/api/v1/auth/login', [
            'email' => 'dua-faktor.api@klinik.test',
            'password' => 'password',
        ]);

        $tanpaKode->assertStatus(422)
            ->assertJsonPath('data.two_factor_required', true)
            ->assertJsonStructure(['errors' => ['kode_2fa']]);

        $kode = app(TwoFactorService::class)->google2fa()->getCurrentOtp($secret);
        $kodeSalah = $kode === '000000' ? '999999' : '000000';

        $this->postJson('/api/v1/auth/login', [
            'email' => 'dua-faktor.api@klinik.test',
            'password' => 'password',
            'kode_2fa' => $kodeSalah,
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'dua-faktor.api@klinik.test',
            'password' => 'password',
            'kode_2fa' => $kode,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.two_factor_aktif', true)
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
