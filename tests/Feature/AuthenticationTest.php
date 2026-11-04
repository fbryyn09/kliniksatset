<?php

namespace Tests\Feature;

use App\Models\Dokter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/pasien')->assertRedirect('/login');
        $this->get('/kunjungan')->assertRedirect('/login');
    }

    public function test_user_can_login_and_is_redirected_by_role(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@klinik.test',
        ]);

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->admin()->nonaktif()->create([
            'email' => 'nonaktif@klinik.test',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_each_role_can_access_its_own_dashboard(): void
    {
        $admin = User::factory()->admin()->create();
        $dokter = User::factory()->dokter()->create();
        $petugas = User::factory()->petugas()->create();

        Dokter::factory()->forUser($dokter)->create();

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($dokter)->get('/dokter/dashboard')->assertOk();
        $this->actingAs($petugas)->get('/petugas/dashboard')->assertOk();
    }

    public function test_role_cannot_access_another_roles_dashboard(): void
    {
        $dokter = User::factory()->dokter()->create();
        $petugas = User::factory()->petugas()->create();

        $this->actingAs($dokter)->get('/dashboard')->assertForbidden();
        $this->actingAs($petugas)->get('/dashboard')->assertForbidden();
        $this->actingAs($petugas)->get('/dokter/dashboard')->assertForbidden();
    }
}
