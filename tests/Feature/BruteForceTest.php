<?php

namespace Tests\Feature;

use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BruteForceTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $email, string $password = 'password')
    {
        return $this->from('/login')->post('/login', [
            'email' => $email,
            'password' => $password,
        ]);
    }

    public function test_four_failed_attempts_do_not_lock_the_account(): void
    {
        $pengguna = User::factory()->admin()->create([
            'email' => 'admin@klinik.test',
        ]);

        for ($i = 1; $i <= 4; $i++) {
            $this->login($pengguna->email, 'password-salah')->assertSessionHasErrors('email');
        }

        $pengguna->refresh();

        $this->assertSame(4, $pengguna->gagal_login);
        $this->assertNull($pengguna->terkunci_sampai);
        $this->assertNull($pengguna->diblokir_pada);

        $this->login($pengguna->email)->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($pengguna);
    }

    public function test_fifth_failed_attempt_locks_account_for_five_minutes(): void
    {
        $pengguna = User::factory()->admin()->create([
            'email' => 'admin@klinik.test',
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $this->login($pengguna->email, 'password-salah')->assertSessionHasErrors('email');
        }

        $pengguna->refresh();

        $this->assertSame(1, $pengguna->jumlah_lockout);
        $this->assertNotNull($pengguna->terkunci_sampai);
        $this->assertTrue($pengguna->terkunci_sampai->isFuture());

        // Password benar pun tetap ditolak selama masa kunci.
        $this->login($pengguna->email)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_second_round_of_failures_blocks_the_account(): void
    {
        $pengguna = User::factory()->admin()->create([
            'email' => 'admin@klinik.test',
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $this->login($pengguna->email, 'password-salah');
        }

        $this->travel(6)->minutes();

        for ($i = 1; $i <= 5; $i++) {
            $this->login($pengguna->email, 'password-salah');
        }

        $pengguna->refresh();

        $this->assertNotNull($pengguna->diblokir_pada);
        $this->assertNull($pengguna->terkunci_sampai);

        // Akun diblokir tidak bisa login meski password benar.
        $this->login($pengguna->email)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_successful_login_resets_failure_counters(): void
    {
        $pengguna = User::factory()->admin()->create([
            'email' => 'admin@klinik.test',
            'gagal_login' => 3,
            'jumlah_lockout' => 1,
        ]);

        $this->login($pengguna->email)->assertRedirect('/dashboard');

        $pengguna->refresh();

        $this->assertSame(0, $pengguna->gagal_login);
        $this->assertSame(0, $pengguna->jumlah_lockout);
        $this->assertNull($pengguna->terkunci_sampai);
    }

    public function test_unknown_email_is_rejected_and_recorded(): void
    {
        $this->login('tidak-ada@klinik.test')->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->assertDatabaseHas('login_attempts', [
            'email' => 'tidak-ada@klinik.test',
            'berhasil' => false,
            'alasan' => 'email_tidak_terdaftar',
        ]);
    }

    public function test_super_admin_can_unblock_and_reactivate_account(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $pengguna = User::factory()->dokter()->diblokir()->create([
            'email' => 'dokter-terblokir@klinik.test',
            'status_aktif' => false,
        ]);

        $this->actingAs($superAdmin)
            ->patch(route('pengguna.buka-blokir', $pengguna))
            ->assertRedirect();

        $pengguna->refresh();

        $this->assertNull($pengguna->diblokir_pada);
        $this->assertTrue($pengguna->status_aktif);
        $this->assertSame(0, $pengguna->gagal_login);
        $this->assertSame(0, $pengguna->jumlah_lockout);

        $this->login($pengguna->email)->assertRedirect('/dokter/dashboard');
    }

    public function test_security_events_are_written_to_audit_log(): void
    {
        $pengguna = User::factory()->admin()->create([
            'email' => 'admin@klinik.test',
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $this->login($pengguna->email, 'password-salah');
        }

        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'login_gagal',
        ]);

        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'login_terkunci',
        ]);

        $this->assertGreaterThanOrEqual(
            1,
            LoginAttempt::query()->where('email', $pengguna->email)->count()
        );
    }
}
