<?php

namespace Tests\Feature;

use App\Enums\JenisPerubahanStok;
use App\Enums\StatusKunjungan;
use App\Enums\StatusResep;
use App\Models\DetailResep;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\RekamMedis;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResepDispensingTest extends TestCase
{
    use RefreshDatabase;

    public function test_doctor_can_create_prescription_after_saving_medical_record(): void
    {
        [$dokterUser, $kunjungan] = $this->buatKunjunganDokterDenganRekamMedis();

        $obat = Obat::factory()->stok(30)->create([
            'nama_obat' => 'Amoxicillin 500 mg',
            'harga_jual' => 2500,
        ]);

        $this->actingAs($dokterUser)
            ->get(route('dokter.resep.create', $kunjungan->id))
            ->assertOk()
            ->assertSee('Amoxicillin 500 mg');

        $response = $this->actingAs($dokterUser)
            ->post(route('dokter.resep.store', $kunjungan->id), [
                'catatan_resep' => 'Diberikan setelah makan.',
                'items' => [
                    [
                        'obat_id' => $obat->id,
                        'jumlah' => 5,
                        'dosis' => '3 x 1',
                        'aturan_pakai' => 'Sesudah makan',
                        'catatan' => 'Habiskan',
                    ],
                ],
            ]);

        $resep = Resep::where('kunjungan_id', $kunjungan->id)->firstOrFail();

        $response
            ->assertRedirect(route('dokter.kunjungan.show', $kunjungan->id))
            ->assertSessionHas('success');

        $this->assertSame(StatusResep::Menunggu->value, $resep->status_resep);
        $this->assertCount(1, $resep->detailResep);
        $this->assertSame(5, $resep->detailResep->first()->jumlah);
        $this->assertSame(2500.0, (float) $resep->detailResep->first()->harga_satuan);

        // Stok baru berkurang saat obat diserahkan oleh farmasi.
        $this->assertSame(30, $obat->fresh()->stok);
    }

    public function test_prescription_cannot_be_created_without_medical_record(): void
    {
        $dokterUser = User::factory()->dokter()->create();
        $dokter = Dokter::factory()->forUser($dokterUser)->create();
        $kunjungan = Kunjungan::factory()->create([
            'dokter_id' => $dokter->id,
            'status_kunjungan' => StatusKunjungan::Menunggu->value,
        ]);

        $obat = Obat::factory()->stok(10)->create();

        $this->actingAs($dokterUser)
            ->post(route('dokter.resep.store', $kunjungan->id), [
                'items' => [
                    [
                        'obat_id' => $obat->id,
                        'jumlah' => 1,
                        'dosis' => '1 x 1',
                        'aturan_pakai' => 'Sesudah makan',
                    ],
                ],
            ])
            ->assertRedirect(route('dokter.kunjungan.show', $kunjungan->id))
            ->assertSessionHas('error');

        $this->assertSame(0, Resep::count());
    }

    public function test_prescription_is_rejected_when_medicine_stock_is_insufficient(): void
    {
        [$dokterUser, $kunjungan] = $this->buatKunjunganDokterDenganRekamMedis();

        $obat = Obat::factory()->stok(2)->create();

        $this->actingAs($dokterUser)
            ->post(route('dokter.resep.store', $kunjungan->id), [
                'items' => [
                    [
                        'obat_id' => $obat->id,
                        'jumlah' => 5,
                        'dosis' => '3 x 1',
                        'aturan_pakai' => 'Sesudah makan',
                    ],
                ],
            ])
            ->assertSessionHasErrors('items.0.jumlah');

        $this->assertSame(0, Resep::count());
    }

    public function test_farmasi_can_prepare_and_hand_over_prescription_and_stock_is_reduced(): void
    {
        $petugas = User::factory()->petugas()->create();
        $obat = Obat::factory()->stok(10)->create(['nama_obat' => 'Paracetamol']);

        $kunjungan = Kunjungan::factory()->create();

        $resep = Resep::create([
            'kunjungan_id' => $kunjungan->id,
            'dokter_id' => $kunjungan->dokter_id,
            'tanggal_resep' => today(),
            'status_resep' => StatusResep::Menunggu->value,
        ]);

        DetailResep::create([
            'resep_id' => $resep->id,
            'obat_id' => $obat->id,
            'jumlah' => 4,
            'dosis' => '3 x 1',
            'aturan_pakai' => 'Sesudah makan',
            'harga_satuan' => 1500,
        ]);

        $this->actingAs($petugas)
            ->get(route('farmasi.resep.index'))
            ->assertOk()
            ->assertSee($kunjungan->pasien->nama_pasien);

        $this->actingAs($petugas)
            ->get(route('farmasi.resep.show', $resep->id))
            ->assertOk()
            ->assertSee('Paracetamol');

        $this->actingAs($petugas)
            ->patch(route('farmasi.resep.siapkan', $resep->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(StatusResep::Disiapkan->value, $resep->fresh()->status_resep);

        $this->actingAs($petugas)
            ->patch(route('farmasi.resep.serahkan', $resep->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(StatusResep::Diserahkan->value, $resep->fresh()->status_resep);
        $this->assertSame(6, $obat->fresh()->stok);

        $this->assertDatabaseHas('riwayat_stok_obat', [
            'obat_id' => $obat->id,
            'jenis_perubahan' => JenisPerubahanStok::Keluar->value,
            'jumlah' => 4,
            'stok_sebelum' => 10,
            'stok_sesudah' => 6,
        ]);
    }

    public function test_prescription_cannot_be_handed_over_before_being_prepared(): void
    {
        $petugas = User::factory()->petugas()->create();
        $obat = Obat::factory()->stok(10)->create();

        $kunjungan = Kunjungan::factory()->create();

        $resep = Resep::create([
            'kunjungan_id' => $kunjungan->id,
            'dokter_id' => $kunjungan->dokter_id,
            'tanggal_resep' => today(),
            'status_resep' => StatusResep::Menunggu->value,
        ]);

        DetailResep::create([
            'resep_id' => $resep->id,
            'obat_id' => $obat->id,
            'jumlah' => 2,
            'dosis' => '3 x 1',
            'aturan_pakai' => 'Sesudah makan',
            'harga_satuan' => 1000,
        ]);

        $this->actingAs($petugas)
            ->patch(route('farmasi.resep.serahkan', $resep->id))
            ->assertSessionHasErrors('status');

        $this->assertSame(StatusResep::Menunggu->value, $resep->fresh()->status_resep);
        $this->assertSame(10, $obat->fresh()->stok);
    }

    public function test_prescription_can_be_cancelled_before_handover(): void
    {
        $petugas = User::factory()->petugas()->create();
        $kunjungan = Kunjungan::factory()->create();

        $resep = Resep::create([
            'kunjungan_id' => $kunjungan->id,
            'dokter_id' => $kunjungan->dokter_id,
            'tanggal_resep' => today(),
            'status_resep' => StatusResep::Menunggu->value,
        ]);

        $this->actingAs($petugas)
            ->patch(route('farmasi.resep.batalkan', $resep->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(StatusResep::Dibatalkan->value, $resep->fresh()->status_resep);
    }

    /**
     * @return array{0: User, 1: Kunjungan}
     */
    private function buatKunjunganDokterDenganRekamMedis(): array
    {
        $dokterUser = User::factory()->dokter()->create();
        $dokter = Dokter::factory()->forUser($dokterUser)->create();

        $kunjungan = Kunjungan::factory()->create([
            'dokter_id' => $dokter->id,
            'status_kunjungan' => StatusKunjungan::Menunggu->value,
        ]);

        RekamMedis::create([
            'kunjungan_id' => $kunjungan->id,
            'keluhan' => 'Demam',
            'hasil_pemeriksaan' => 'Suhu tubuh meningkat',
            'diagnosis' => 'Demam',
            'catatan_dokter' => 'Banyak minum.',
        ]);

        return [$dokterUser, $kunjungan];
    }
}
