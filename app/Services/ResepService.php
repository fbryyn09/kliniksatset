<?php

namespace App\Services;

use App\Enums\StatusKunjungan;
use App\Enums\StatusResep;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\Obat;
use App\Models\Resep;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ResepService
{
    /**
     * Membuat resep beserta detail obat untuk kunjungan milik dokter.
     *
     * @param  array<string, mixed>  $data
     */
    public function buat(Kunjungan $kunjungan, Dokter $dokter, array $data): Resep
    {
        if ($kunjungan->resep()->exists()) {
            throw ValidationException::withMessages([
                'kunjungan' => 'Kunjungan ini sudah memiliki resep.',
            ]);
        }

        if (! $kunjungan->rekamMedis()->exists()) {
            throw ValidationException::withMessages([
                'kunjungan' => 'Simpan hasil pemeriksaan terlebih dahulu sebelum membuat resep.',
            ]);
        }

        if (in_array($kunjungan->status_kunjungan, [
            StatusKunjungan::Batal->value,
            StatusKunjungan::TidakHadir->value,
        ], true)) {
            throw ValidationException::withMessages([
                'kunjungan' => 'Resep tidak dapat dibuat untuk kunjungan yang dibatalkan.',
            ]);
        }

        $daftarObat = Obat::whereIn(
            'id',
            collect($data['items'])->pluck('obat_id')
        )->get()->keyBy('id');

        if ($daftarObat->count() !== collect($data['items'])->pluck('obat_id')->unique()->count()) {
            throw ValidationException::withMessages([
                'items' => 'Terdapat obat yang tidak ditemukan.',
            ]);
        }

        foreach ($data['items'] as $index => $item) {
            $obat = $daftarObat[$item['obat_id']];

            if (! $obat->status_aktif) {
                throw ValidationException::withMessages([
                    "items.{$index}.obat_id" => 'Obat '.$obat->nama_obat.' sedang tidak aktif.',
                ]);
            }

            if ((int) $item['jumlah'] > $obat->stok) {
                throw ValidationException::withMessages([
                    "items.{$index}.jumlah" => 'Stok '.$obat->nama_obat
                        .' tidak mencukupi (tersedia '.$obat->stok.').',
                ]);
            }
        }

        return DB::transaction(function () use ($data, $kunjungan, $dokter, $daftarObat) {
            $resep = Resep::create([
                'kunjungan_id' => $kunjungan->id,
                'dokter_id' => $dokter->id,
                'tanggal_resep' => today(),
                'catatan_resep' => $data['catatan_resep'] ?? null,
                'status_resep' => StatusResep::Menunggu->value,
            ]);

            foreach ($data['items'] as $item) {
                $obat = $daftarObat[$item['obat_id']];

                $resep->detailResep()->create([
                    'obat_id' => $obat->id,
                    'jumlah' => $item['jumlah'],
                    'dosis' => $item['dosis'],
                    'aturan_pakai' => $item['aturan_pakai'],
                    'catatan' => $item['catatan'] ?? null,
                    'harga_satuan' => $obat->harga_jual,
                ]);
            }

            return $resep->load(['detailResep.obat', 'kunjungan.pasien', 'dokter.pengguna']);
        });
    }
}
