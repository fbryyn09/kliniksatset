<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
