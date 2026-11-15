<?php

namespace Tests\Feature;

use App\Models\Dokter;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private string $secret = 'JBSWY3DPEHPK3PXP';

    protected function setUp(): void
    {
        parent::setUp();

        config(['security.two_factor.enforced_roles' => ['super_admin', 'admin']]);
    }

    private function login(User $pengguna)
    {
        return $this->from('/login')->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);
    }

    private function kodeSekarang(?string $secret = null): string
    {
        return (new Google2FA)->getCurrentOtp($secret ?? $this->secret);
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

        $this->login($admin);

        $this->post(route('keamanan.dua-faktor.mulai'))
            ->assertRedirect(route('keamanan.dua-faktor.konfirmasi'));

        $secret = $this->app['session.store']->get('two_factor.setup_secret');

        $this->assertNotEmpty($secret);

        $this->get(route('keamanan.dua-faktor.konfirmasi'))
            ->assertOk()
            ->assertSee($secret);

        $this->post(route('keamanan.dua-faktor.simpan'), [
            'code' => $this->kodeSekarang($secret),
        ])
            ->assertRedirect(route('keamanan.index'))
            ->assertSessionHas('recovery_codes');

        $admin->refresh();

        $this->assertNotNull($admin->two_factor_confirmed_at);
        $this->assertTrue($admin->hasTwoFactorEnabled());
        $this->assertCount(8, $admin->two_factor_recovery_codes);

        $tersimpan = DB::table('pengguna')->where('id', $admin->id)->value('two_factor_secret');

        $this->assertNotSame($secret, $tersimpan);
    }

    public function test_login_requires_two_factor_code_when_enabled(): void
    {
        $admin = User::factory()->admin()->duaFaktor($this->secret)->create();

        $this->login($admin)->assertRedirect(route('two-factor.challenge'));

        $this->assertGuest();

        $this->get(route('two-factor.challenge'))->assertOk();

        $this->post(route('two-factor.verify'), [
            'code' => $this->kodeSekarang(),
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_optional_role_with_two_factor_enabled_is_still_challenged(): void
    {
        $dokter = User::factory()->dokter()->duaFaktor($this->secret)->create();

        $this->login($dokter)->assertRedirect(route('two-factor.challenge'));

        $this->assertGuest();
    }

    public function test_five_wrong_two_factor_codes_cancel_pending_login(): void
    {
        $admin = User::factory()->admin()->duaFaktor($this->secret)->create();

        $this->login($admin);

        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('two-factor.verify'), ['code' => '12345']);
        }

        $this->assertGuest();

        $this->get(route('two-factor.challenge'))->assertRedirect(route('login'));
    }

    public function test_recovery_code_can_be_used_once(): void
    {
        $layanan = app(TwoFactorService::class);
        $kode = $layanan->buatKodePemulihan();

        $admin = User::factory()->admin()->create([
            'two_factor_secret' => $this->secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $layanan->hashKodePemulihan($kode),
        ]);

        $this->login($admin);

        $this->post(route('two-factor.verify'), [
            'recovery_code' => $kode[0],
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($admin);
        $this->assertCount(7, $admin->refresh()->two_factor_recovery_codes);

        $this->post('/logout');

        $this->login($admin);

        $this->post(route('two-factor.verify'), [
            'recovery_code' => $kode[0],
        ])->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_super_admin_can_reset_another_users_two_factor(): void
    {
        config(['security.two_factor.enforced_roles' => []]);

        $superAdmin = User::factory()->superAdmin()->create();
        $target = User::factory()->admin()->duaFaktor($this->secret)->create();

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

    public function test_optional_role_can_disable_two_factor_with_password_and_code(): void
    {
        $dokter = User::factory()->dokter()->duaFaktor($this->secret)->create();

        $this->actingAs($dokter)
            ->delete(route('keamanan.dua-faktor.nonaktifkan'), [
                'password' => 'password',
                'code' => $this->kodeSekarang(),
            ])
            ->assertRedirect();

        $this->assertFalse($dokter->refresh()->hasTwoFactorEnabled());
    }
}
