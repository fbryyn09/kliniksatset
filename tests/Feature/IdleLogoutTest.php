<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdleLogoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Nilai tetap agar pengujian tidak bergantung pada pengaturan .env.
        config([
            'security.idle_timeout' => 300,
            'security.idle_warning' => 60,
        ]);
    }

    public function test_session_is_logged_out_after_idle_timeout(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/dashboard')->assertOk();

        $this->travel(301)->seconds();

        $this->get('/dashboard')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_activity_extends_the_session(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/dashboard')->assertOk();

        $this->travel(200)->seconds();
        $this->get('/dashboard')->assertOk();

        $this->travel(200)->seconds();
        $this->get('/dashboard')->assertOk();

        $this->travel(200)->seconds();
        $this->get('/dashboard')->assertOk();
    }

    public function test_blocked_user_is_logged_out_immediately(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/dashboard')->assertOk();

        $admin->forceFill(['diblokir_pada' => now()])->save();

        $this->get('/dashboard')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_heartbeat_returns_remaining_seconds(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->postJson(route('sesi.aktivitas'))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'timeout' => 300,
            ]);
    }

    public function test_idle_timeout_can_be_configured(): void
    {
        config(['security.idle_timeout' => 60]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/dashboard')->assertOk();

        $this->travel(61)->seconds();

        $this->get('/dashboard')->assertRedirect('/login');

        $this->assertGuest();
    }
}
