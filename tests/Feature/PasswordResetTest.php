<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_lupa_kata_sandi_dapat_diakses_tamu(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Lupa kata sandi');
    }

    public function test_permintaan_reset_selalu_menampilkan_pesan_generik(): void
    {
        $pengguna = User::factory()->admin()->create([
            'email' => 'reset@klinik.test',
        ]);

        Notification::fake();

        $this->post(route('password.email'), ['email' => 'tidak-ada@klinik.test'])
            ->assertSessionHas('status');

        $this->post(route('password.email'), ['email' => $pengguna->email])
            ->assertSessionHas('status');

        Notification::assertSentTo($pengguna, ResetPassword::class);
    }

    public function test_halaman_reset_dapat_diakses_dengan_token(): void
    {
        $pengguna = User::factory()->admin()->create([
            'email' => 'reset@klinik.test',
        ]);

        $token = Password::broker()->createToken($pengguna);

        $this->get(route('password.reset', ['token' => $token, 'email' => $pengguna->email]))
            ->assertOk()
            ->assertSee('Atur ulang kata sandi');
    }

    public function test_kata_sandi_dapat_diatur_ulang_dengan_token_valid(): void
    {
        $pengguna = User::factory()->admin()->create([
            'email' => 'reset@klinik.test',
            'must_change_password' => true,
            'gagal_login' => 3,
            'jumlah_lockout' => 1,
            'terkunci_sampai' => now()->addMinutes(5),
        ]);

        $token = Password::broker()->createToken($pengguna);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $pengguna->email,
            'password' => 'PasswordBaru123!',
            'password_confirmation' => 'PasswordBaru123!',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $pengguna->refresh();

        $this->assertTrue(Hash::check('PasswordBaru123!', $pengguna->password));
        $this->assertFalse($pengguna->must_change_password);
        $this->assertSame(0, (int) $pengguna->gagal_login);
        $this->assertSame(0, (int) $pengguna->jumlah_lockout);
        $this->assertNull($pengguna->terkunci_sampai);

        $this->assertDatabaseHas('log_aktivitas', [
            'aktivitas' => 'password_direset_mandiri',
            'pengguna_id' => $pengguna->id,
        ]);
    }

    public function test_reset_ditolak_dengan_token_tidak_valid(): void
    {
        $pengguna = User::factory()->admin()->create([
            'email' => 'reset@klinik.test',
        ]);

        $this->from(route('password.reset', ['token' => 'token-salah']))
            ->post(route('password.update'), [
                'token' => 'token-salah',
                'email' => $pengguna->email,
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordBaru123!',
            ])->assertRedirect(route('password.reset', ['token' => 'token-salah']))
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $pengguna->fresh()->password));
    }

    public function test_reset_menolak_password_yang_tidak_memenuhi_kebijakan(): void
    {
        $pengguna = User::factory()->admin()->create([
            'email' => 'reset@klinik.test',
        ]);

        $token = Password::broker()->createToken($pengguna);

        $this->from(route('password.reset', ['token' => $token]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $pengguna->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ])->assertRedirect(route('password.reset', ['token' => $token]))
            ->assertSessionHasErrors('password');
    }
}
