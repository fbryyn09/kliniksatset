<?php

namespace Tests\Feature;

use App\Models\Kunjungan;
use App\Models\Pasien;
use App\Models\RekamMedis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasienTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_search_patients_by_name_nik_or_medical_record_number(): void
    {
        $admin = User::factory()->admin()->create();

        $budi = Pasien::factory()->create([
            'nama_pasien' => 'Budi Santoso',
            'nik' => '3201010101010001',
        ]);

        $siti = Pasien::factory()->create([
            'nama_pasien' => 'Siti Aminah',
            'nik' => '3201010101010002',
        ]);

        $this->actingAs($admin)
            ->get(route('pasien.index', ['q' => 'Budi']))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Aminah');

        $this->actingAs($admin)
            ->get(route('pasien.index', ['q' => $siti->nik]))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Santoso');

        $this->actingAs($admin)
            ->get(route('pasien.index', ['q' => $budi->nomor_rekam_medis]))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Aminah');
    }

    public function test_patient_detail_shows_visit_history(): void
    {
        $admin = User::factory()->admin()->create();
        $pasien = Pasien::factory()->create();

        $kunjungan = Kunjungan::factory()->create([
            'pasien_id' => $pasien->id,
        ]);

        RekamMedis::create([
            'kunjungan_id' => $kunjungan->id,
            'keluhan' => 'Demam tiga hari',
            'hasil_pemeriksaan' => 'Suhu tubuh meningkat',
            'diagnosis' => 'Demam tifoid',
        ]);

        $this->actingAs($admin)
            ->get(route('pasien.show', $pasien->id))
            ->assertOk()
            ->assertSee('Riwayat Kunjungan')
            ->assertSee('Demam tifoid')
            ->assertSee('Menunggu');
    }

    public function test_patient_with_visit_history_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $pasien = Pasien::factory()->create();

        Kunjungan::factory()->create([
            'pasien_id' => $pasien->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('pasien.destroy', $pasien->id))
            ->assertRedirect(route('pasien.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('pasien', ['id' => $pasien->id]);
    }
}
