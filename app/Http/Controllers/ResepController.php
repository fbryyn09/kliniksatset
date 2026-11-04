<?php

namespace App\Http\Controllers;

use App\Enums\StatusKunjungan;
use App\Enums\StatusResep;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\LogAktivitas;
use App\Models\Obat;
use App\Models\Resep;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ResepController extends Controller
{
    /**
     * Formulir pembuatan resep untuk kunjungan dokter.
     */
    public function create($id)
    {
        $dokter = $this->dokterAktif();
        $kunjungan = $this->kunjunganMilikDokter($dokter, $id);

        if ($kunjungan->resep) {
            return redirect()
                ->route('dokter.kunjungan.show', $kunjungan->id)
                ->with('error', 'Kunjungan ini sudah memiliki resep.');
        }

        if (! $kunjungan->rekamMedis) {
            return redirect()
                ->route('dokter.kunjungan.show', $kunjungan->id)
                ->with('error', 'Simpan hasil pemeriksaan terlebih dahulu sebelum membuat resep.');
        }

        if (in_array($kunjungan->status_kunjungan, [
            StatusKunjungan::Batal->value,
            StatusKunjungan::TidakHadir->value,
        ], true)) {
            return redirect()
                ->route('dokter.kunjungan.show', $kunjungan->id)
                ->with('error', 'Resep tidak dapat dibuat untuk kunjungan yang dibatalkan.');
        }

        $obat = Obat::where('status_aktif', true)
            ->orderBy('nama_obat')
            ->get();

        return view('dokter.resep.create', compact('kunjungan', 'obat'));
    }

    /**
     * Menyimpan resep beserta detail obat.
     */
    public function store(Request $request, $id)
    {
        $dokter = $this->dokterAktif();
        $kunjungan = $this->kunjunganMilikDokter($dokter, $id);

        if ($kunjungan->resep) {
            return redirect()
                ->route('dokter.kunjungan.show', $kunjungan->id)
                ->with('error', 'Kunjungan ini sudah memiliki resep.');
        }

        if (! $kunjungan->rekamMedis) {
            return redirect()
                ->route('dokter.kunjungan.show', $kunjungan->id)
                ->with('error', 'Simpan hasil pemeriksaan terlebih dahulu sebelum membuat resep.');
        }

        $validated = $request->validate([
            'catatan_resep' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.obat_id' => ['required', 'integer', 'exists:obat,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.dosis' => ['required', 'string', 'max:100'],
            'items.*.aturan_pakai' => ['required', 'string', 'max:255'],
            'items.*.catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $daftarObat = Obat::whereIn(
            'id',
            collect($validated['items'])->pluck('obat_id')
        )->get()->keyBy('id');

        if ($daftarObat->count() !== collect($validated['items'])->pluck('obat_id')->unique()->count()) {
            throw ValidationException::withMessages([
                'items' => 'Terdapat obat yang tidak ditemukan.',
            ]);
        }

        foreach ($validated['items'] as $index => $item) {
            $obat = $daftarObat[$item['obat_id']];

            if (! $obat->status_aktif) {
                throw ValidationException::withMessages([
                    "items.{$index}.obat_id" => 'Obat '.$obat->nama_obat.' sedang tidak aktif.',
                ]);
            }

            if ((int) $item['jumlah'] > $obat->stok) {
                throw ValidationException::withMessages([
                    "items.{$index}.jumlah" => 'Stok '.$obat->nama_obat.' tidak mencukupi (tersedia '.$obat->stok.').',
                ]);
            }
        }

        DB::transaction(function () use ($validated, $kunjungan, $dokter, $daftarObat) {
            $resep = Resep::create([
                'kunjungan_id' => $kunjungan->id,
                'dokter_id' => $dokter->id,
                'tanggal_resep' => today(),
                'catatan_resep' => $validated['catatan_resep'] ?? null,
                'status_resep' => StatusResep::Menunggu->value,
            ]);

            foreach ($validated['items'] as $item) {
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
        });

        LogAktivitas::catat(
            'resep_dibuat',
            'Membuat resep untuk kunjungan #'.$kunjungan->id.' dengan '
                .count($validated['items']).' item obat.'
        );

        return redirect()
            ->route('dokter.kunjungan.show', $kunjungan->id)
            ->with('success', 'Resep berhasil dibuat dan diteruskan ke farmasi.');
    }

    private function dokterAktif(): Dokter
    {
        return Dokter::where('pengguna_id', Auth::id())->firstOrFail();
    }

    private function kunjunganMilikDokter(Dokter $dokter, $id): Kunjungan
    {
        return Kunjungan::with(['pasien', 'rekamMedis', 'resep'])
            ->where('dokter_id', $dokter->id)
            ->where('id', $id)
            ->firstOrFail();
    }
}
