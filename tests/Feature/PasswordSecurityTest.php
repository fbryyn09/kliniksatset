<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['security.two_factor.enforced_roles' => []]);
    }

    public function test_user_with_expired_temporary_password_is_forced_to_change_it(): void
    {
        $admin = User::factory()->admin()->create([
            'must_change_password' => true,
        ]);

        $this->actingAs($admin)
            ->get('/pasien')
            ->assertRedirect(route('keamanan.password'));

        $this->actingAs($admin)
            ->get(route('keamanan.password'))
            ->assertOk();
    }

    public function test_user_can_change_password_with_strong_password(): void
    {
        $admin = User::factory()->admin()->create([
            'must_change_password' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('keamanan.password.update'), [
                'password_lama' => 'password',
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordBaru123!',
            ])
            ->assertRedirect(route('keamanan.index'));

        $admin->refresh();

        $this->assertFalse($admin->must_change_password);
        $this->assertTrue(password_verify('PasswordBaru123!', $admin->password));

        $this->actingAs($admin)->get('/pasien')->assertOk();
    }

    public function test_weak_password_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('keamanan.password.update'), [
                'password_lama' => 'password',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(password_verify('password', $admin->refresh()->password));
    }

    public function test_temporary_password_from_admin_forces_change_on_next_login(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $dokter = User::factory()->dokter()->create();

        $response = $this->actingAs($superAdmin)
            ->post(route('pengguna.reset-password', $dokter));

        $passwordSementara = $response->getSession()->get('password_sementara');

        $this->assertNotEmpty($passwordSementara);

        $this->post('/logout');

        $this->from('/login')->post('/login', [
            'email' => $dokter->email,
            'password' => $passwordSementara,
        ])->assertRedirect('/dokter/dashboard');

        $this->get('/dokter/dashboard')->assertRedirect(route('keamanan.password'));
    }
}
