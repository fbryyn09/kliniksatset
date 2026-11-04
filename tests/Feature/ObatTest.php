<?php

namespace Tests\Feature;

use App\Enums\JenisPerubahanStok;
use App\Enums\StatusResep;
use App\Models\DetailResep;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ObatTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_manage_medicines_and_initial_stock_is_recorded(): void
    {
        $petugas = User::factory()->petugas()->create();

        $this->actingAs($petugas)->get(route('obat.index'))->assertOk();
        $this->actingAs($petugas)->get(route('obat.create'))->assertOk();

        $response = $this->actingAs($petugas)->post(route('obat.store'), [
            'kode_obat' => 'OBT-100',
            'nama_obat' => 'Paracetamol 500 mg',
            'kategori' => 'Analgesik',
            'satuan' => 'Tablet',
            'stok' => 20,
            'stok_minimum' => 5,
            'harga_beli' => 1000,
            'harga_jual' => 2000,
            'status_aktif' => '1',
        ]);

        $obat = Obat::where('kode_obat', 'OBT-100')->firstOrFail();

        $response
            ->assertRedirect(route('obat.show', $obat->id))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('riwayat_stok_obat', [
            'obat_id' => $obat->id,
            'jenis_perubahan' => JenisPerubahanStok::Masuk->value,
            'jumlah' => 20,
            'stok_sebelum' => 0,
            'stok_sesudah' => 20,
        ]);

        $this->actingAs($petugas)
            ->get(route('obat.show', $obat->id))
            ->assertOk()
            ->assertSee('Paracetamol 500 mg');

        $this->actingAs($petugas)->get(route('obat.edit', $obat->id))->assertOk();
    }

    public function test_stock_mutation_updates_stock_and_history(): void
    {
        $petugas = User::factory()->petugas()->create();
        $obat = Obat::factory()->stok(10)->create();

        $this->actingAs($petugas)
            ->post(route('obat.stok', $obat->id), [
                'jenis_perubahan' => JenisPerubahanStok::Masuk->value,
                'jumlah' => 5,
                'keterangan' => 'Pembelian dari supplier',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(15, $obat->fresh()->stok);

        $this->actingAs($petugas)
            ->post(route('obat.stok', $obat->id), [
                'jenis_perubahan' => JenisPerubahanStok::Keluar->value,
                'jumlah' => 3,
                'keterangan' => 'Pemakaian internal',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(12, $obat->fresh()->stok);
        $this->assertSame(2, $obat->riwayatStok()->count());
        $this->assertDatabaseHas('riwayat_stok_obat', [
            'obat_id' => $obat->id,
            'jenis_perubahan' => JenisPerubahanStok::Keluar->value,
            'jumlah' => 3,
            'stok_sebelum' => 15,
            'stok_sesudah' => 12,
        ]);
    }

    public function test_stock_out_cannot_exceed_available_stock(): void
    {
        $petugas = User::factory()->petugas()->create();
        $obat = Obat::factory()->stok(4)->create();

        $this->actingAs($petugas)
            ->post(route('obat.stok', $obat->id), [
                'jenis_perubahan' => JenisPerubahanStok::Keluar->value,
                'jumlah' => 5,
            ])
            ->assertSessionHasErrors('jumlah');

        $this->assertSame(4, $obat->fresh()->stok);
        $this->assertSame(0, $obat->riwayatStok()->count());
    }

    public function test_staff_can_toggle_medicine_status(): void
    {
        $petugas = User::factory()->petugas()->create();
        $obat = Obat::factory()->create(['status_aktif' => true]);

        $this->actingAs($petugas)
            ->patch(route('obat.status', $obat->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse($obat->fresh()->status_aktif);
    }

    public function test_medicine_used_by_prescription_cannot_be_deleted(): void
    {
        $petugas = User::factory()->petugas()->create();
        $obat = Obat::factory()->create();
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
            'jumlah' => 1,
            'dosis' => '3 x 1',
            'aturan_pakai' => 'Sesudah makan',
            'harga_satuan' => 1000,
        ]);

        $this->actingAs($petugas)
            ->delete(route('obat.destroy', $obat->id))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('obat', ['id' => $obat->id]);
    }

    public function test_doctor_cannot_access_medicine_management(): void
    {
        $dokter = User::factory()->dokter()->create();

        $this->actingAs($dokter)->get(route('obat.index'))->assertForbidden();
    }
}
