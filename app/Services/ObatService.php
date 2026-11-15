<?php

namespace App\Services;

use App\Enums\JenisPerubahanStok;
use App\Models\Obat;
use App\Models\RiwayatStokObat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ObatService
{
    /**
     * Menyimpan obat baru beserta stok awal.
     *
     * @param  array<string, mixed>  $data
     */
    public function buat(array $data, ?int $penggunaId = null): Obat
    {
        return DB::transaction(function () use ($data, $penggunaId) {
            $obat = Obat::create($data);

            if ($obat->stok > 0) {
                RiwayatStokObat::create([
                    'obat_id' => $obat->id,
                    'pengguna_id' => $penggunaId ?? Auth::id(),
                    'jenis_perubahan' => JenisPerubahanStok::Masuk->value,
                    'jumlah' => $obat->stok,
                    'stok_sebelum' => 0,
                    'stok_sesudah' => $obat->stok,
                    'keterangan' => 'Stok awal obat',
                ]);
            }

            return $obat;
        });
    }

    /**
     * Memperbarui data obat tanpa mengubah stok langsung.
     *
     * @param  array<string, mixed>  $data
     */
    public function perbarui(Obat $obat, array $data): Obat
    {
        unset($data['stok']);

        $obat->update($data);

        return $obat->refresh();
    }

    /**
     * Menghapus obat beserta riwayat stoknya.
     */
    public function hapus(Obat $obat): void
    {
        DB::transaction(function () use ($obat) {
            $obat->riwayatStok()->delete();
            $obat->delete();
        });
    }

    /**
     * Mencatat mutasi stok masuk atau keluar.
     *
     * @param  array<string, mixed>  $data
     */
    public function tambahStok(Obat $obat, array $data, ?int $penggunaId = null): Obat
    {
        return DB::transaction(function () use ($obat, $data, $penggunaId) {
            $obat = Obat::lockForUpdate()->findOrFail($obat->id);
            $jenis = JenisPerubahanStok::from($data['jenis_perubahan']);
            $jumlah = (int) $data['jumlah'];
            $stokSebelum = $obat->stok;

            if ($jenis === JenisPerubahanStok::Keluar && $jumlah > $stokSebelum) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah stok keluar melebihi stok yang tersedia ('.$stokSebelum.').',
                ]);
            }

            $stokSesudah = $jenis === JenisPerubahanStok::Masuk
                ? $stokSebelum + $jumlah
                : $stokSebelum - $jumlah;

            $obat->update(['stok' => $stokSesudah]);

            RiwayatStokObat::create([
                'obat_id' => $obat->id,
                'pengguna_id' => $penggunaId ?? Auth::id(),
                'jenis_perubahan' => $jenis->value,
                'jumlah' => $jumlah,
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokSesudah,
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            return $obat->refresh();
        });
    }
}
