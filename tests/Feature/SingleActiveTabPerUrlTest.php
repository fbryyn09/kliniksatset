<?php

namespace Tests\Feature;

use App\Models\Peran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SingleActiveTabPerUrlTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Peran::firstOrCreate(['nama_peran' => 'petugas_klinik']);

        $this->user = User::factory()->petugas()->create();
    }

    /**
     * Skenario 1: Tab baru dengan URL sama (browser sama) — tab lama logout otomatis.
     */
    public function test_new_tab_same_url_logs_out_old_tab(): void
    {
        // Tab 1: login dengan tab ID tab_001.
        $response1 = $this->actingAs($this->user)
            ->withHeaders(['X-Tab-Id' => 'tab_001'])
            ->get('/keamanan');

        $response1->assertStatus(200);

        // Tab 2: buka URL sama dengan sinyal takeover tab baru.
        $response2 = $this->withHeaders([
            'X-Tab-Id' => 'tab_002',
            'X-Tab-Takeover' => '1',
        ])->get('/keamanan');

        $response2->assertStatus(200);

        // Tab 1 coba akses lagi tanpa takeover -> ditolak dan redirect ke login.
        $response3 = $this->withHeaders([
            'X-Tab-Id' => 'tab_001',
            'X-Tab-Takeover' => '0',
        ])->get('/keamanan');

        $response3->assertRedirect('/login');

        // Tab 2 refresh URL sama -> tetap 200 karena masih tab aktif.
        $response4 = $this->withHeaders(['X-Tab-Id' => 'tab_002'])
            ->get('/keamanan');

        $response4->assertStatus(200);
    }

    /**
     * Skenario 2: URL berbeda di browser sama — kedua tab tetap aktif.
     */
    public function test_different_urls_same_browser_both_tabs_active(): void
    {
        // Tab 1: akses dashboard dengan tab ID tab_001.
        $response1 = $this->actingAs($this->user)
            ->withHeaders(['X-Tab-Id' => 'tab_001'])
            ->get('/keamanan');

        $response1->assertStatus(200);

        // Tab 2: akses pasien dengan tab ID tab_002 — URL berbeda, middleware tidak logout.
        $response2 = $this->actingAs($this->user)
            ->withHeaders(['X-Tab-Id' => 'tab_002'])
            ->get('/keamanan/password');

        $response2->assertStatus(200);

        // Tab 1 coba akses dashboard lagi — masih aktif karena URL sama dengan tab_001.
        $response3 = $this->actingAs($this->user)
            ->withHeaders(['X-Tab-Id' => 'tab_001'])
            ->get('/keamanan');

        $response3->assertStatus(200);
    }

    /**
     * Skenario 3: Tidak ada tab ID — middleware skip dan lanjutkan request.
     */
    public function test_no_tab_id_header_middleware_skips(): void
    {
        $response = $this->actingAs($this->user)
            ->get('/keamanan');

        $response->assertStatus(200);
    }

    /**
     * API request — middleware skip (tidak apply ke API).
     */
    public function test_api_requests_skip_middleware(): void
    {
        $response = $this->actingAs($this->user)
            ->withHeaders(['X-Tab-Id' => 'tab_001'])
            ->getJson('/api/test');

        // API tidak ada route, tapi poin adalah middleware skip untuk request expectsJson.
        $response->assertStatus(404);
    }
}
