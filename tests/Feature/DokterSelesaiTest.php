<?php

namespace Tests\Feature;

use App\Enums\StatusKunjungan;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DokterSelesaiTest extends TestCase
{
    use RefreshDatabase;

    public function test_doctor_can_finish_a_visit_directly_without_medical_record(): void
    {
        $dokterUser = User::factory()->dokter()->create();
        $dokter = Dokter::factory()->forUser($dokterUser)->create();

        $kunjungan = Kunjungan::factory()->create([
            'dokter_id' => $dokter->id,
            'status_kunjungan' => StatusKunjungan::Dipanggil->value,
        ]);

        $this->actingAs($dokterUser)
            ->patch(route('dokter.kunjungan.selesai', $kunjungan->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $kunjungan->refresh();

        $this->assertSame(StatusKunjungan::Selesai->value, $kunjungan->status_kunjungan);
        $this->assertNotNull($kunjungan->waktu_selesai);
    }

    public function test_doctor_can_finish_a_visit_that_is_still_waiting(): void
    {
        $dokterUser = User::factory()->dokter()->create();
        $dokter = Dokter::factory()->forUser($dokterUser)->create();

        $kunjungan = Kunjungan::factory()->create([
            'dokter_id' => $dokter->id,
            'status_kunjungan' => StatusKunjungan::Menunggu->value,
        ]);

        $this->actingAs($dokterUser)
            ->patch(route('dokter.kunjungan.selesai', $kunjungan->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(
            StatusKunjungan::Selesai->value,
            $kunjungan->fresh()->status_kunjungan
        );
    }

    public function test_doctor_cannot_finish_another_doctors_visit(): void
    {
        $dokterUser = User::factory()->dokter()->create();
        $dokter = Dokter::factory()->forUser($dokterUser)->create();
        $dokterLain = Dokter::factory()->create();

        $kunjungan = Kunjungan::factory()->create([
            'dokter_id' => $dokterLain->id,
            'status_kunjungan' => StatusKunjungan::Menunggu->value,
        ]);

        $this->actingAs($dokterUser)
            ->patch(route('dokter.kunjungan.selesai', $kunjungan->id))
            ->assertNotFound();

        $this->assertSame(
            StatusKunjungan::Menunggu->value,
            $kunjungan->fresh()->status_kunjungan
        );
    }

    public function test_finished_visit_cannot_be_finished_again(): void
    {
        $dokterUser = User::factory()->dokter()->create();
        $dokter = Dokter::factory()->forUser($dokterUser)->create();

        $kunjungan = Kunjungan::factory()->create([
            'dokter_id' => $dokter->id,
            'status_kunjungan' => StatusKunjungan::Selesai->value,
            'waktu_selesai' => now(),
        ]);

        $this->actingAs($dokterUser)
            ->patch(route('dokter.kunjungan.selesai', $kunjungan->id))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_doctor_can_complete_medical_record_after_finishing_directly(): void
    {
        $dokterUser = User::factory()->dokter()->create();
        $dokter = Dokter::factory()->forUser($dokterUser)->create();

        $kunjungan = Kunjungan::factory()->create([
            'dokter_id' => $dokter->id,
            'status_kunjungan' => StatusKunjungan::Selesai->value,
            'waktu_selesai' => now()->subMinutes(5),
        ]);

        $this->actingAs($dokterUser)
            ->get(route('dokter.pemeriksaan.create', $kunjungan->id))
            ->assertOk()
            ->assertSee('Pemeriksaan Pasien');

        $this->actingAs($dokterUser)
            ->post(route('dokter.pemeriksaan.store', $kunjungan->id), [
                'keluhan' => 'Demam',
                'hasil_pemeriksaan' => 'Suhu 38 derajat',
                'diagnosis' => 'Demam tifoid',
            ])
            ->assertRedirect(route('dokter.kunjungan.show', $kunjungan->id))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('rekam_medis', [
            'kunjungan_id' => $kunjungan->id,
            'diagnosis' => 'Demam tifoid',
        ]);

        $this->assertSame(
            StatusKunjungan::Selesai->value,
            $kunjungan->fresh()->status_kunjungan
        );
    }

    public function test_doctor_dashboard_and_queue_show_direct_finish_action(): void
    {
        $dokterUser = User::factory()->dokter()->create();
        $dokter = Dokter::factory()->forUser($dokterUser)->create();

        $kunjungan = Kunjungan::factory()->create([
            'dokter_id' => $dokter->id,
            'tanggal_kunjungan' => today()->toDateString(),
            'status_kunjungan' => StatusKunjungan::Menunggu->value,
        ]);

        $this->actingAs($dokterUser)
            ->get(route('dokter.dashboard'))
            ->assertOk()
            ->assertSee(route('dokter.kunjungan.selesai', $kunjungan->id), false);

        $this->actingAs($dokterUser)
            ->get(route('dokter.antrean'))
            ->assertOk()
            ->assertSee(route('dokter.kunjungan.selesai', $kunjungan->id), false);
    }
}
