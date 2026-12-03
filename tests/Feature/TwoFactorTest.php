<?php

namespace Tests\Feature;

use App\Models\Dokter;
use App\Models\EmailOtp;
use App\Models\User;
use App\Models\UserSession;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private string $kodeOtp = '123456';

    protected function setUp(): void
    {
        parent::setUp();

        config(['security.two_factor.enforced_roles' => ['super_admin', 'admin']]);
    }

    private function siapkanOtp(): void
    {
        Mail::fake();

        $this->partialMock(TwoFactorService::class, function ($mock) {
            $mock->shouldReceive('buatKodeOtp')->andReturn($this->kodeOtp);
        });
    }

    private function login(User $pengguna)
    {
        return $this->from('/login')->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);
    }

    private function sesiPendingTerbaru(User $pengguna): UserSession
    {
        return UserSession::query()
            ->where('user_id', $pengguna->id)
            ->latest('id')
            ->firstOrFail();
    }

    private function tautanKonfirmasi(UserSession $session): string
    {
        return URL::temporarySignedRoute(
            'two-factor.konfirmasi-sesi',
            $session->expires_at,
            ['token' => $session->session_reference]
        );
    }

    private function tautanProsesKonfirmasi(UserSession $session): string
    {
        return URL::temporarySignedRoute(
            'two-factor.proses-konfirmasi-sesi',
            $session->expires_at,
            ['token' => $session->session_reference]
        );
    }

    private function buatSesiAktifLain(User $pengguna): UserSession
    {
        return UserSession::create([
            'user_id' => $pengguna->id,
            'session_type' => 'web',
            'session_reference' => 'sesi-lama-'.$pengguna->id,
            'ip_address' => '10.10.10.10',
            'user_agent' => 'perangkat-lama',
            'device_info' => 'Desktop',
            'is_confirmed' => true,
            'confirmed_at' => now(),
            'expires_at' => now()->addDay(),
            'last_activity' => now(),
        ]);
    }

    public function test_admin_is_forced_to_enroll_two_factor(): void
    {
        $admin = User::factory()->admin()->create();

        $this->login($admin)->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertRedirect(route('keamanan.index'));
    }

    public function test_admin_can_enroll_two_factor_and_receives_recovery_codes(): void
    {
        $admin = User::factory()->admin()->create();

        $this->siapkanOtp();

        $this->login($admin);

        $this->post(route('keamanan.dua-faktor.mulai'))
            ->assertRedirect(route('keamanan.dua-faktor.konfirmasi'));

        $this->get(route('keamanan.dua-faktor.konfirmasi'))
            ->assertOk()
            ->assertSee($admin->email);

        $this->post(route('keamanan.dua-faktor.simpan'), [
            'code' => $this->kodeOtp,
        ])
            ->assertRedirect(route('keamanan.index'))
            ->assertSessionHas('recovery_codes');

        $admin->refresh();

        $this->assertNotNull($admin->two_factor_confirmed_at);
        $this->assertTrue($admin->hasTwoFactorEnabled());
        $this->assertNull($admin->two_factor_secret);
        $this->assertCount(8, $admin->two_factor_recovery_codes);
    }

    public function test_login_meminta_konfirmasi_email_sebelum_mengirim_otp(): void
    {
        $admin = User::factory()->admin()->duaFaktor()->create();

        $this->siapkanOtp();

        $this->login($admin)->assertRedirect(route('two-factor.otp'));

        $this->assertGuest();

        $session = $this->sesiPendingTerbaru($admin);

        $this->assertFalse($session->is_confirmed);
        $this->assertDatabaseMissing('email_otps', [
            'email' => $admin->email,
            'purpose' => EmailOtp::PURPOSE_LOGIN,
        ]);

        $this->get(route('two-factor.otp'))
            ->assertOk()
            ->assertSee('Periksa Email Anda');

        $this->post($this->tautanProsesKonfirmasi($session), [
            'aksi' => 'ya',
        ])->assertRedirect(route('two-factor.otp'));

        $this->assertTrue($session->refresh()->is_confirmed);
        $this->assertDatabaseHas('email_otps', [
            'email' => $admin->email,
            'purpose' => EmailOtp::PURPOSE_LOGIN,
        ]);

        $this->get(route('two-factor.otp'))
            ->assertOk()
            ->assertSee('Masukkan Kode OTP');

        $this->post(route('two-factor.verifikasi-otp'), [
            'kode' => $this->kodeOtp,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_tombol_ya_di_email_langsung_mengirim_otp(): void
    {
        $admin = User::factory()->admin()->duaFaktor()->create();

        $this->siapkanOtp();

        $this->login($admin);

        $session = $this->sesiPendingTerbaru($admin);

        $this->flushSession();

        $this->assertDatabaseMissing('email_otps', [
            'email' => $admin->email,
            'purpose' => EmailOtp::PURPOSE_LOGIN,
        ]);

        $urlYa = URL::temporarySignedRoute(
            'two-factor.konfirmasi-email',
            $session->expires_at,
            ['token' => $session->session_reference, 'aksi' => 'ya']
        );

        $this->get($urlYa)
            ->assertOk()
            ->assertSee('Kode OTP Sudah Dikirim')
            ->assertDontSee('Memproses Konfirmasi');

        $this->assertTrue($session->refresh()->is_confirmed);
        $this->assertDatabaseHas('email_otps', [
            'email' => $admin->email,
            'purpose' => EmailOtp::PURPOSE_LOGIN,
        ]);
    }

    public function test_tombol_bukan_saya_di_email_memakai_halaman_konfirmasi_aman(): void
    {
        $admin = User::factory()->admin()->duaFaktor()->create();

        $this->siapkanOtp();

        $this->login($admin);

        $session = $this->sesiPendingTerbaru($admin);

        $this->flushSession();

        $urlBukanSaya = URL::temporarySignedRoute(
            'two-factor.konfirmasi-email',
            $session->expires_at,
            ['token' => $session->session_reference, 'aksi' => 'bukan_saya']
        );

        $this->get($urlBukanSaya)
            ->assertOk()
            ->assertSee('Memproses Konfirmasi')
            ->assertSee('value="bukan_saya"', false);

        // Membuka tombol "Bukan saya" belum mengeksekusi penolakan.
        $this->assertFalse($session->refresh()->isRejected());
    }

    public function test_konfirmasi_dari_browser_email_menampilkan_halaman_berhasil(): void
    {
        $admin = User::factory()->admin()->duaFaktor()->create();

        $this->siapkanOtp();

        $this->login($admin);

        $session = $this->sesiPendingTerbaru($admin);

        // Simulasikan tautan email dibuka di browser/perangkat lain.
        $this->flushSession();

        $this->post($this->tautanProsesKonfirmasi($session), [
            'aksi' => 'ya',
        ])->assertOk()
            ->assertSee('Sesi Login Dikonfirmasi');
    }

    public function test_optional_role_with_two_factor_enabled_is_still_challenged(): void
    {
        $dokter = User::factory()->dokter()->duaFaktor()->create();

        $this->siapkanOtp();

        $this->login($dokter)->assertRedirect(route('two-factor.otp'));

        $this->assertGuest();
    }

    public function test_otp_can_only_be_resent_after_cooldown(): void
    {
        $admin = User::factory()->admin()->duaFaktor()->create();

        $this->siapkanOtp();

        $this->login($admin);

        $this->post($this->tautanProsesKonfirmasi($this->sesiPendingTerbaru($admin)), [
            'aksi' => 'ya',
        ])->assertRedirect(route('two-factor.otp'));

        $this->from(route('two-factor.otp'))
            ->post(route('two-factor.kirim-ulang-otp'))
            ->assertRedirect(route('two-factor.otp'))
            ->assertSessionHasErrors('email');

        $this->travel(2)->minutes();

        $this->from(route('two-factor.otp'))
            ->post(route('two-factor.kirim-ulang-otp'))
            ->assertRedirect(route('two-factor.otp'))
            ->assertSessionHas('status');

        $this->post(route('two-factor.verifikasi-otp'), [
            'kode' => $this->kodeOtp,
        ])->assertRedirect('/dashboard');
    }

    public function test_login_requires_session_confirmation_when_another_session_is_active(): void
    {
        $admin = User::factory()->admin()->duaFaktor()->create();
        $this->buatSesiAktifLain($admin);

        $this->siapkanOtp();

        $this->login($admin)->assertRedirect(route('two-factor.otp'));

        $session = $this->sesiPendingTerbaru($admin);

        $this->get($this->tautanKonfirmasi($session))
            ->assertOk()
            ->assertSee('Apakah ini Anda?');

        $this->post($this->tautanProsesKonfirmasi($session), [
            'aksi' => 'ya',
        ])->assertRedirect(route('two-factor.otp'));

        $this->post(route('two-factor.verifikasi-otp'), [
            'kode' => $this->kodeOtp,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_rejecting_session_revokes_tokens_and_requires_password_change(): void
    {
        $admin = User::factory()->admin()->duaFaktor()->create();
        $admin->createToken('perangkat-lama');

        $this->buatSesiAktifLain($admin);

        DB::table('sessions')->insert([
            'id' => 'sesi-web-lama',
            'user_id' => $admin->id,
            'ip_address' => '10.10.10.10',
            'user_agent' => 'perangkat-lama',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->siapkanOtp();

        $this->login($admin)->assertRedirect(route('two-factor.otp'));

        $session = $this->sesiPendingTerbaru($admin);

        $response = $this->post($this->tautanProsesKonfirmasi($session), [
            'aksi' => 'bukan_saya',
        ]);

        $response->assertRedirect();

        $urlGantiPassword = (string) $response->headers->get('Location');

        $this->assertStringContainsString(
            '/password/wajib-diubah/'.$session->session_reference,
            $urlGantiPassword
        );

        $this->assertTrue($admin->refresh()->must_change_password);
        $this->assertSame(0, $admin->tokens()->count());
        $this->assertSame(1, UserSession::where('user_id', $admin->id)->count());
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-web-lama']);

        $this->get($urlGantiPassword)
            ->assertOk()
            ->assertSee('Ubah Password Anda');

        $urlUpdatePassword = URL::temporarySignedRoute(
            'password.wajib-diubah.update',
            $session->expires_at,
            ['token' => $session->session_reference]
        );

        $this->post($urlUpdatePassword, [
            'password_lama' => 'password',
            'password' => 'PasswordBaruKlinik123!',
            'password_confirmation' => 'PasswordBaruKlinik123!',
        ])->assertRedirect(route('login'));

        $admin->refresh();

        $this->assertFalse($admin->must_change_password);
        $this->assertSame(0, UserSession::where('user_id', $admin->id)->count());
    }

    public function test_otp_aktivasi_2fa_tidak_dapat_dipakai_untuk_login(): void
    {
        $admin = User::factory()->admin()->duaFaktor()->create();

        $this->siapkanOtp();

        $this->login($admin);

        $this->post($this->tautanProsesKonfirmasi($this->sesiPendingTerbaru($admin)), [
            'aksi' => 'ya',
        ])->assertRedirect(route('two-factor.otp'));

        EmailOtp::create([
            'email' => $admin->email,
            'purpose' => EmailOtp::PURPOSE_2FA_ACTIVATION,
            'user_id' => $admin->id,
            'otp_hash' => Hash::make('999999'),
            'expires_at' => now()->addMinutes(5),
            'ip_address' => '127.0.0.1',
        ]);

        $this->post(route('two-factor.verifikasi-otp'), [
            'kode' => '999999',
        ])->assertSessionHasErrors('kode');

        $this->assertGuest();
    }

    public function test_percobaan_otp_kumulatif_tidak_reset_setelah_kirim_ulang(): void
    {
        $admin = User::factory()->admin()->duaFaktor()->create();

        $this->siapkanOtp();

        $this->login($admin);

        $session = $this->sesiPendingTerbaru($admin);

        $this->post($this->tautanProsesKonfirmasi($session), [
            'aksi' => 'ya',
        ])->assertRedirect(route('two-factor.otp'));

        $this->post(route('two-factor.verifikasi-otp'), ['kode' => '000000']);
        $this->post(route('two-factor.verifikasi-otp'), ['kode' => '000001']);

        $this->assertSame(2, $session->refresh()->otp_attempts);

        $this->post(route('two-factor.kirim-ulang-otp'))->assertRedirect();

        $this->assertSame(2, $session->refresh()->otp_attempts);

        for ($i = 0; $i < 3; $i++) {
            $this->post(route('two-factor.verifikasi-otp'), ['kode' => '000000']);
        }

        $this->assertGuest();
        $this->assertNotNull($admin->refresh()->terkunci_sampai);
    }

    public function test_five_wrong_otp_codes_cancel_pending_login(): void
    {
        $admin = User::factory()->admin()->duaFaktor()->create();

        $this->siapkanOtp();

        $this->login($admin);

        $this->post($this->tautanProsesKonfirmasi($this->sesiPendingTerbaru($admin)), [
            'aksi' => 'ya',
        ])->assertRedirect(route('two-factor.otp'));

        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('two-factor.verifikasi-otp'), ['kode' => '000000']);
        }

        $this->assertGuest();
        $this->assertNotNull($admin->refresh()->terkunci_sampai);

        $this->get(route('two-factor.otp'))->assertRedirect(route('login'));
    }

    public function test_recovery_code_can_be_used_once(): void
    {
        $layanan = app(TwoFactorService::class);
        $kode = $layanan->buatKodePemulihan();

        $admin = User::factory()->admin()->create([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $layanan->hashKodePemulihan($kode),
        ]);

        Mail::fake();

        $this->login($admin)->assertRedirect(route('two-factor.otp'));

        $this->post($this->tautanProsesKonfirmasi($this->sesiPendingTerbaru($admin)), [
            'aksi' => 'ya',
        ])->assertRedirect(route('two-factor.otp'));

        $this->post(route('two-factor.verifikasi-otp'), [
            'recovery_code' => $kode[0],
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($admin);
        $this->assertCount(7, $admin->refresh()->two_factor_recovery_codes);

        $this->post('/logout');

        $this->login($admin);

        $this->post($this->tautanProsesKonfirmasi($this->sesiPendingTerbaru($admin)), [
            'aksi' => 'ya',
        ])->assertRedirect(route('two-factor.otp'));

        $this->post(route('two-factor.verifikasi-otp'), [
            'recovery_code' => $kode[0],
        ])->assertSessionHasErrors('kode');

        $this->assertGuest();
    }

    public function test_super_admin_can_reset_another_users_two_factor(): void
    {
        config(['security.two_factor.enforced_roles' => []]);

        $superAdmin = User::factory()->superAdmin()->create();
        $target = User::factory()->admin()->duaFaktor()->create();

        $this->actingAs($superAdmin)
            ->post(route('pengguna.reset-2fa', $target))
            ->assertRedirect();

        $target->refresh();

        $this->assertNull($target->two_factor_secret);
        $this->assertNull($target->two_factor_confirmed_at);
        $this->assertNull($target->two_factor_recovery_codes);
    }

    public function test_doctor_is_not_forced_to_enroll_two_factor(): void
    {
        $dokter = User::factory()->dokter()->create();

        Dokter::factory()->forUser($dokter)->create();

        $this->login($dokter)->assertRedirect('/dokter/dashboard');

        $this->get('/dokter/dashboard')->assertOk();
    }

    public function test_optional_role_can_disable_two_factor_with_password_and_email_otp(): void
    {
        $dokter = User::factory()->dokter()->duaFaktor()->create();

        $this->siapkanOtp();

        $this->actingAs($dokter)
            ->post(route('keamanan.dua-faktor.kirim-otp'))
            ->assertRedirect();

        $this->actingAs($dokter)
            ->delete(route('keamanan.dua-faktor.nonaktifkan'), [
                'password' => 'password',
                'code' => $this->kodeOtp,
            ])
            ->assertRedirect();

        $this->assertFalse($dokter->refresh()->hasTwoFactorEnabled());
    }
}
