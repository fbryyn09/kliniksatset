<?php

namespace Tests\Feature;

use App\Enums\StatusKunjungan;
use App\Enums\StatusResep;
use App\Enums\StatusTagihan;
use App\Models\DetailResep;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Resep;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagihanTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_create_invoice_with_prescription_cost_included(): void
    {
        $petugas = User::factory()->petugas()->create();
        $kunjungan = Kunjungan::factory()->create([
            'status_kunjungan' => StatusKunjungan::Selesai->value,
        ]);

        $obat = Obat::factory()->create(['harga_jual' => 1500]);

        $resep = Resep::create([
            'kunjungan_id' => $kunjungan->id,
            'dokter_id' => $kunjungan->dokter_id,
            'tanggal_resep' => today(),
            'status_resep' => StatusResep::Menunggu->value,
        ]);

        DetailResep::create([
            'resep_id' => $resep->id,
            'obat_id' => $obat->id,
            'jumlah' => 10,
            'dosis' => '3 x 1',
            'aturan_pakai' => 'Sesudah makan',
            'harga_satuan' => 1500,
        ]);

        $this->actingAs($petugas)
            ->get(route('tagihan.create', ['kunjungan_id' => $kunjungan->id]))
            ->assertOk()
            ->assertSee($kunjungan->pasien->nama_pasien);

        $response = $this->actingAs($petugas)->post(route('tagihan.store'), [
            'kunjungan_id' => $kunjungan->id,
            'biaya_pemeriksaan' => 50000,
            'biaya_tindakan' => 10000,
            'biaya_lainnya' => 5000,
        ]);

        $tagihan = Tagihan::where('kunjungan_id', $kunjungan->id)->firstOrFail();

        $response
            ->assertRedirect(route('tagihan.show', $tagihan->id))
            ->assertSessionHas('success');

        $this->assertSame(15000.0, (float) $tagihan->biaya_obat);
        $this->assertSame(50000.0, (float) $tagihan->biaya_pemeriksaan);
        $this->assertSame(80000.0, (float) $tagihan->total_tagihan);
        $this->assertSame(StatusTagihan::BelumBayar->value, $tagihan->status_tagihan);

        $this->actingAs($petugas)
            ->get(route('tagihan.index'))
            ->assertOk()
            ->assertSee($tagihan->nomor_tagihan);

        $this->actingAs($petugas)
            ->get(route('tagihan.show', $tagihan->id))
            ->assertOk()
            ->assertSee($tagihan->nomor_tagihan);
    }

    public function test_visit_cannot_have_more_than_one_invoice(): void
    {
        $petugas = User::factory()->petugas()->create();
        $kunjungan = Kunjungan::factory()->create();

        $this->buatTagihan($kunjungan, 50000);

        $this->actingAs($petugas)
            ->post(route('tagihan.store'), [
                'kunjungan_id' => $kunjungan->id,
                'biaya_pemeriksaan' => 50000,
            ])
            ->assertSessionHasErrors('kunjungan_id');

        $this->assertSame(1, Tagihan::count());
    }

    public function test_partial_and_full_payments_update_invoice_status(): void
    {
        $petugas = User::factory()->petugas()->create();
        $kunjungan = Kunjungan::factory()->create();
        $tagihan = $this->buatTagihan($kunjungan, 100000);

        $this->actingAs($petugas)
            ->post(route('tagihan.bayar', $tagihan->id), [
                'jumlah_bayar' => 40000,
                'metode_pembayaran' => 'tunai',
                'keterangan' => 'Pembayaran pertama',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $tagihan->refresh();

        $this->assertSame(StatusTagihan::Sebagian->value, $tagihan->status_tagihan);
        $this->assertSame(40000.0, $tagihan->totalDibayar());
        $this->assertSame(60000.0, $tagihan->sisaTagihan());
        $this->assertDatabaseHas('pembayaran', [
            'tagihan_id' => $tagihan->id,
            'jumlah_bayar' => 40000,
            'metode_pembayaran' => 'tunai',
        ]);

        $this->actingAs($petugas)
            ->post(route('tagihan.bayar', $tagihan->id), [
                'jumlah_bayar' => 60000,
                'metode_pembayaran' => 'qris',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $tagihan->refresh();

        $this->assertSame(StatusTagihan::Lunas->value, $tagihan->status_tagihan);
        $this->assertSame(0.0, $tagihan->sisaTagihan());
    }

    public function test_payment_cannot_exceed_remaining_invoice_amount(): void
    {
        $petugas = User::factory()->petugas()->create();
        $kunjungan = Kunjungan::factory()->create();
        $tagihan = $this->buatTagihan($kunjungan, 50000);

        $this->actingAs($petugas)
            ->post(route('tagihan.bayar', $tagihan->id), [
                'jumlah_bayar' => 60000,
                'metode_pembayaran' => 'tunai',
            ])
            ->assertSessionHasErrors('jumlah_bayar');

        $this->assertSame(StatusTagihan::BelumBayar->value, $tagihan->fresh()->status_tagihan);
        $this->assertSame(0, $tagihan->pembayaran()->count());
    }

    public function test_fully_paid_invoice_cannot_receive_another_payment(): void
    {
        $petugas = User::factory()->petugas()->create();
        $kunjungan = Kunjungan::factory()->create();
        $tagihan = $this->buatTagihan($kunjungan, 25000);

        $this->actingAs($petugas)
            ->post(route('tagihan.bayar', $tagihan->id), [
                'jumlah_bayar' => 25000,
                'metode_pembayaran' => 'debit',
            ])
            ->assertSessionHas('success');

        $this->actingAs($petugas)
            ->post(route('tagihan.bayar', $tagihan->id), [
                'jumlah_bayar' => 1000,
                'metode_pembayaran' => 'tunai',
            ])
            ->assertSessionHasErrors('jumlah_bayar');
    }

    public function test_doctor_cannot_access_invoice_management(): void
    {
        $dokter = User::factory()->dokter()->create();

        $this->actingAs($dokter)->get(route('tagihan.index'))->assertForbidden();
    }

    private function buatTagihan(Kunjungan $kunjungan, float $total): Tagihan
    {
        return Tagihan::create([
            'kunjungan_id' => $kunjungan->id,
            'nomor_tagihan' => 'INV-TEST-'.$kunjungan->id,
            'biaya_pemeriksaan' => $total,
            'biaya_obat' => 0,
            'biaya_tindakan' => 0,
            'biaya_lainnya' => 0,
            'total_tagihan' => $total,
            'status_tagihan' => StatusTagihan::BelumBayar->value,
        ]);
    }
}
