<?php

namespace App\Services;

use App\Enums\JenisPerubahanStok;
use App\Enums\StatusResep;
use App\Models\Obat;
use App\Models\Resep;
use App\Models\RiwayatStokObat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DispensingService
{
    /**
     * Menandai resep sedang disiapkan.
     */
    public function siapkan(Resep $resep): Resep
    {
        $statusSekarang = StatusResep::tryFrom($resep->status_resep);

        if (! $statusSekarang || ! $statusSekarang->bolehBerubahKe(StatusResep::Disiapkan->value)) {
            throw ValidationException::withMessages([
                'status' => 'Resep ini tidak dapat disiapkan pada status saat ini.',
            ]);
        }

        $resep->update(['status_resep' => StatusResep::Disiapkan->value]);

        return $resep->refresh();
    }

    /**
     * Menyerahkan obat dan mengurangi stok secara otomatis.
     */
    public function serahkan(Resep $resep, ?int $penggunaId = null): Resep
    {
        return DB::transaction(function () use ($resep, $penggunaId) {
            $resep = Resep::with('detailResep')
                ->lockForUpdate()
                ->findOrFail($resep->id);

            if ($resep->status_resep !== StatusResep::Disiapkan->value) {
                throw ValidationException::withMessages([
                    'status' => 'Resep harus berstatus sedang disiapkan sebelum diserahkan.',
                ]);
            }

            foreach ($resep->detailResep as $detail) {
                $obat = Obat::lockForUpdate()->findOrFail($detail->obat_id);
                $jumlah = (int) $detail->jumlah;

                if ($jumlah > $obat->stok) {
                    throw ValidationException::withMessages([
                        'stok' => 'Stok '.$obat->nama_obat
                            .' tidak mencukupi (tersedia '.$obat->stok.').',
                    ]);
                }

                $stokSebelum = $obat->stok;
                $stokSesudah = $stokSebelum - $jumlah;

                $obat->update(['stok' => $stokSesudah]);

                RiwayatStokObat::create([
                    'obat_id' => $obat->id,
                    'pengguna_id' => $penggunaId ?? Auth::id(),
                    'jenis_perubahan' => JenisPerubahanStok::Keluar->value,
                    'jumlah' => $jumlah,
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSesudah,
                    'keterangan' => 'Dispensing resep #'.$resep->id,
                ]);
            }

            $resep->update(['status_resep' => StatusResep::Diserahkan->value]);

            return $resep->load(['detailResep.obat', 'kunjungan.pasien', 'dokter.pengguna']);
        });
    }

    /**
     * Membatalkan resep yang belum diserahkan.
     */
    public function batalkan(Resep $resep): Resep
    {
        $statusSekarang = StatusResep::tryFrom($resep->status_resep);

        if (! $statusSekarang || ! $statusSekarang->bolehBerubahKe(StatusResep::Dibatalkan->value)) {
            throw ValidationException::withMessages([
                'status' => 'Resep ini tidak dapat dibatalkan pada status saat ini.',
            ]);
        }

        $resep->update(['status_resep' => StatusResep::Dibatalkan->value]);

        return $resep->refresh();
    }
}
