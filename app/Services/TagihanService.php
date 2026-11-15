<?php

namespace App\Services;

use App\Enums\StatusResep;
use App\Enums\StatusTagihan;
use App\Models\Kunjungan;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TagihanService
{
    /**
     * Membuat tagihan baru untuk kunjungan.
     *
     * @param  array<string, mixed>  $data
     */
    public function buat(array $data): Tagihan
    {
        return DB::transaction(function () use ($data) {
            $kunjungan = Kunjungan::with('resep.detailResep')
                ->lockForUpdate()
                ->findOrFail($data['kunjungan_id']);

            if ($kunjungan->tagihan()->exists()) {
                throw ValidationException::withMessages([
                    'kunjungan_id' => 'Kunjungan ini sudah memiliki tagihan.',
                ]);
            }

            $biayaObat = 0.0;

            if ($kunjungan->resep && $kunjungan->resep->status_resep !== StatusResep::Dibatalkan->value) {
                $biayaObat = $kunjungan->resep->totalBiaya();
            }

            $biayaTindakan = (float) ($data['biaya_tindakan'] ?? 0);
            $biayaLainnya = (float) ($data['biaya_lainnya'] ?? 0);
            $total = (float) $data['biaya_pemeriksaan'] + $biayaObat + $biayaTindakan + $biayaLainnya;

            return Tagihan::create([
                'kunjungan_id' => $kunjungan->id,
                'nomor_tagihan' => 'INV-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4)),
                'biaya_pemeriksaan' => $data['biaya_pemeriksaan'],
                'biaya_obat' => $biayaObat,
                'biaya_tindakan' => $biayaTindakan,
                'biaya_lainnya' => $biayaLainnya,
                'total_tagihan' => $total,
                'status_tagihan' => StatusTagihan::dariTotal($total, 0)->value,
            ])->load(['kunjungan.pasien', 'pembayaran']);
        });
    }

    /**
     * Mencatat pembayaran tagihan.
     *
     * @param  array<string, mixed>  $data
     */
    public function bayar(Tagihan $tagihan, array $data, ?int $penggunaId = null): Pembayaran
    {
        return DB::transaction(function () use ($tagihan, $data, $penggunaId) {
            $tagihan = Tagihan::lockForUpdate()->findOrFail($tagihan->id);

            $totalDibayar = (float) Pembayaran::where('tagihan_id', $tagihan->id)
                ->sum('jumlah_bayar');

            $sisaTagihan = (float) $tagihan->total_tagihan - $totalDibayar;
            $jumlahBayar = (float) $data['jumlah_bayar'];

            if ($sisaTagihan <= 0) {
                throw ValidationException::withMessages([
                    'jumlah_bayar' => 'Tagihan ini sudah lunas.',
                ]);
            }

            if ($jumlahBayar > $sisaTagihan) {
                throw ValidationException::withMessages([
                    'jumlah_bayar' => 'Jumlah pembayaran melebihi sisa tagihan (Rp '
                        .number_format($sisaTagihan, 0, ',', '.').').',
                ]);
            }

            $pembayaran = Pembayaran::create([
                'tagihan_id' => $tagihan->id,
                'pengguna_id' => $penggunaId ?? Auth::id(),
                'nomor_pembayaran' => 'PAY-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4)),
                'jumlah_bayar' => $jumlahBayar,
                'metode_pembayaran' => $data['metode_pembayaran'],
                'tanggal_pembayaran' => now(),
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            $totalDibayarBaru = $totalDibayar + $jumlahBayar;

            $tagihan->update([
                'status_tagihan' => StatusTagihan::dariTotal(
                    (float) $tagihan->total_tagihan,
                    $totalDibayarBaru
                )->value,
            ]);

            return $pembayaran->load('pengguna');
        });
    }
}
