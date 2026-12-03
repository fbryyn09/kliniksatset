<?php

namespace Tests\Feature;

use App\Enums\NamaPeran;
use App\Models\Peran;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Fokus pengujian ini adalah hak akses, bukan alur 2FA.
        config(['security.two_factor.enforced_roles' => []]);
    }

    public function test_super_admin_can_access_admin_routes(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)->get('/dashboard')->assertOk();
        $this->actingAs($superAdmin)->get('/pasien')->assertOk();
        $this->actingAs($superAdmin)->get('/pengguna')->assertOk();
        $this->actingAs($superAdmin)->get('/laporan/log-aktivitas')->assertOk();
    }

    public function test_super_admin_can_manage_all_accounts(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $adminLain = User::factory()->admin()->create();

        $this->actingAs($superAdmin)
            ->patch(route('pengguna.status', $adminLain))
            ->assertRedirect();

        $this->assertFalse($adminLain->refresh()->status_aktif);
    }

    public function test_super_admin_can_change_user_role(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $petugas = User::factory()->petugas()->create();

        Peran::firstOrCreate(['nama_peran' => NamaPeran::Dokter->value]);

        $this->actingAs($superAdmin)
            ->patch(route('pengguna.peran', $petugas), [
                'peran' => NamaPeran::Dokter->value,
            ])
            ->assertRedirect();

        $this->assertTrue($petugas->refresh()->hasRole(NamaPeran::Dokter));
    }

    public function test_admin_cannot_change_user_role(): void
    {
        $admin = User::factory()->admin()->create();
        $dokter = User::factory()->dokter()->create();

        $this->actingAs($admin)
            ->patch(route('pengguna.peran', $dokter), [
                'peran' => NamaPeran::Admin->value,
            ])
            ->assertForbidden();

        $this->assertTrue($dokter->refresh()->hasRole(NamaPeran::Dokter));
    }

    public function test_admin_cannot_manage_admin_or_super_admin_accounts(): void
    {
        $admin = User::factory()->admin()->create();
        $superAdmin = User::factory()->superAdmin()->create();
        $adminLain = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('pengguna.status', $superAdmin))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('pengguna.reset-password', $adminLain))
            ->assertForbidden();
    }

    public function test_admin_can_reactivate_blocked_doctor(): void
    {
        $admin = User::factory()->admin()->create();
        $dokter = User::factory()->dokter()->diblokir()->create();

        $this->actingAs($admin)
            ->patch(route('pengguna.buka-blokir', $dokter))
            ->assertRedirect();

        $this->assertNull($dokter->refresh()->diblokir_pada);
        $this->assertTrue($dokter->status_aktif);
    }

    public function test_super_admin_cannot_deactivate_own_account(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)
            ->patch(route('pengguna.status', $superAdmin))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertTrue($superAdmin->refresh()->status_aktif);
    }

    public function test_super_admin_can_reset_user_password(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $dokter = User::factory()->dokter()->create();

        $this->actingAs($superAdmin)
            ->post(route('pengguna.reset-password', $dokter))
            ->assertRedirect()
            ->assertSessionHas('password_sementara');

        $this->assertTrue($dokter->refresh()->must_change_password);
    }

    public function test_reset_password_mencabut_token_dan_sesi_lama(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $dokter = User::factory()->dokter()->create();

        $dokter->createToken('perangkat-lama');

        UserSession::create([
            'user_id' => $dokter->id,
            'session_type' => 'web',
            'session_reference' => 'sesi-lama-reset-password',
            'ip_address' => '10.0.0.1',
            'user_agent' => 'perangkat-lama',
            'device_info' => 'Desktop',
            'is_confirmed' => true,
            'confirmed_at' => now(),
            'expires_at' => now()->addDay(),
            'last_activity' => now(),
        ]);

        DB::table('sessions')->insert([
            'id' => 'sesi-laravel-lama',
            'user_id' => $dokter->id,
            'ip_address' => '10.0.0.1',
            'user_agent' => 'perangkat-lama',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($superAdmin)
            ->post(route('pengguna.reset-password', $dokter))
            ->assertRedirect();

        $this->assertSame(0, $dokter->tokens()->count());
        $this->assertSame(0, UserSession::where('user_id', $dokter->id)->count());
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-laravel-lama']);
    }

    public function test_super_admin_dapat_membuat_akun_super_admin_baru(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)
            ->post(route('pengguna.store'), [
                'nama_pengguna' => 'Super Admin Baru',
                'email' => 'superadmin.baru@klinik.test',
                'peran' => NamaPeran::SuperAdmin->value,
                'password' => 'PasswordKlinik123!',
                'password_confirmation' => 'PasswordKlinik123!',
                'status_aktif' => '1',
            ])
            ->assertRedirect(route('pengguna.index'));

        $baru = User::where('email', 'superadmin.baru@klinik.test')->firstOrFail();

        $this->assertTrue($baru->hasRole(NamaPeran::SuperAdmin));
        $this->assertTrue($baru->status_aktif);
    }

    public function test_admin_tidak_dapat_membuat_akun_admin_dari_web(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('pengguna.store'), [
                'nama_pengguna' => 'Admin Ilegal',
                'email' => 'admin.ilegal@klinik.test',
                'peran' => NamaPeran::Admin->value,
                'password' => 'PasswordKlinik123!',
                'password_confirmation' => 'PasswordKlinik123!',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('pengguna', ['email' => 'admin.ilegal@klinik.test']);
    }

    public function test_perintah_superadmin_buat_membuat_akun_baru(): void
    {
        $this->artisan('superadmin:buat', [
            '--email' => 'pemilik.asli@example.com',
            '--nama' => 'Pemilik Klinik',
        ])
            ->expectsQuestion(
                'Password baru (minimal 12 karakter, kombinasi huruf besar/kecil, angka, dan simbol)',
                'PemilikKlinik123!'
            )
            ->expectsQuestion('Ulangi password baru', 'PemilikKlinik123!')
            ->assertExitCode(0);

        $pengguna = User::where('email', 'pemilik.asli@example.com')->firstOrFail();

        $this->assertTrue($pengguna->hasRole(NamaPeran::SuperAdmin));
        $this->assertSame('Pemilik Klinik', $pengguna->nama_pengguna);
        $this->assertTrue($pengguna->status_aktif);
        $this->assertFalse($pengguna->must_change_password);
        $this->assertNotNull($pengguna->email_verified_at);
        $this->assertTrue(Hash::check('PemilikKlinik123!', $pengguna->password));
    }

    public function test_perintah_superadmin_buat_mempromosikan_akun_lama_dan_mencabut_sesi(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->createToken('perangkat-lama');

        UserSession::create([
            'user_id' => $admin->id,
            'session_type' => 'web',
            'session_reference' => 'sesi-admin-lama',
            'ip_address' => '10.0.0.2',
            'user_agent' => 'perangkat-lama',
            'device_info' => 'Desktop',
            'is_confirmed' => true,
            'confirmed_at' => now(),
            'expires_at' => now()->addDay(),
            'last_activity' => now(),
        ]);

        DB::table('sessions')->insert([
            'id' => 'sesi-laravel-admin-lama',
            'user_id' => $admin->id,
            'ip_address' => '10.0.0.2',
            'user_agent' => 'perangkat-lama',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->artisan('superadmin:buat', [
            '--email' => $admin->email,
            '--promosi' => true,
        ])
            ->expectsConfirmation('Ganti password akun ini juga?', 'no')
            ->assertExitCode(0);

        $this->assertTrue($admin->refresh()->hasRole(NamaPeran::SuperAdmin));
        $this->assertSame(0, $admin->tokens()->count());
        $this->assertSame(0, UserSession::where('user_id', $admin->id)->count());
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-laravel-admin-lama']);
    }
}
