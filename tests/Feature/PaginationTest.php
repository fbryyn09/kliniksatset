<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_log_page_uses_bootstrap_pagination_markup(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (range(1, 25) as $nomor) {
            LogAktivitas::create([
                'pengguna_id' => $admin->id,
                'aktivitas' => 'login',
                'deskripsi' => 'Catatan demo ke-'.$nomor,
                'status' => 'berhasil',
            ]);
        }

        $response = $this->actingAs($admin)->get(route('laporan.log'));

        $response->assertOk();
        $response->assertSee('page-item', false);
        $response->assertSee('page-link', false);
        $response->assertDontSee('w-5 h-5', false);
    }
}
