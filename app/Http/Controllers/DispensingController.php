<?php

namespace App\Http\Controllers;

use App\Enums\JenisPerubahanStok;
use App\Enums\StatusResep;
use App\Models\LogAktivitas;
use App\Models\Obat;
use App\Models\Resep;
use App\Models\RiwayatStokObat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DispensingController extends Controller
{
    /**
     * Daftar resep yang masuk ke farmasi.
     */
    public function index(Request $request)
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(StatusResep::values())],
        ]);

        $resep = Resep::with(['kunjungan.pasien', 'dokter.pengguna', 'detailResep'])
            ->when($filter['q'] ?? null, function ($query, $q) {
                $query->whereHas('kunjungan.pasien', function ($pasien) use ($q) {
                    $pasien->where('nama_pasien', 'like', "%{$q}%")
                        ->orWhere('nik', 'like', "%{$q}%")
                        ->orWhere('nomor_rekam_medis', 'like', "%{$q}%");
                });
            })
            ->when($filter['status'] ?? null, fn ($query, $status) => $query->where('status_resep', $status))
            ->latest('tanggal_resep')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $ringkasan = [
            'menunggu' => Resep::where('status_resep', StatusResep::Menunggu->value)->count(),
            'disiapkan' => Resep::where('status_resep', StatusResep::Disiapkan->value)->count(),
            'diserahkan' => Resep::where('status_resep', StatusResep::Diserahkan->value)->count(),
        ];

        return view('farmasi.resep.index', [
            'resep' => $resep,
            'filter' => $filter,
            'ringkasan' => $ringkasan,
            'statusOptions' => StatusResep::options(),
        ]);
    }

    /**
     * Detail resep dan tindakan farmasi.
     */
    public function show($id)
    {
        $resep = Resep::with([
            'kunjungan.pasien',
            'kunjungan.dokter.pengguna',
            'dokter.pengguna',
            'detailResep.obat',
        ])->findOrFail($id);

        return view('farmasi.resep.show', compact('resep'));
    }

    /**
     * Mengubah status resep menjadi sedang disiapkan.
     */
    public function siapkan($id)
    {
        $resep = Resep::findOrFail($id);
        $statusSekarang = StatusResep::tryFrom($resep->status_resep);

        if (! $statusSekarang || ! $statusSekarang->bolehBerubahKe(StatusResep::Disiapkan->value)) {
            return back()->with('error', 'Resep ini tidak dapat disiapkan pada status saat ini.');
        }

        $resep->update(['status_resep' => StatusResep::Disiapkan->value]);

        LogAktivitas::catat(
            'resep_disiapkan',
            'Menandai resep #'.$resep->id.' sedang disiapkan.'
        );

        return back()->with('success', 'Resep ditandai sedang disiapkan.');
    }

    /**
     * Menyerahkan obat dan mengurangi stok secara otomatis.
     */
    public function serahkan($id)
    {
        $resep = DB::transaction(function () use ($id) {
            $resep = Resep::with('detailResep')
                ->lockForUpdate()
                ->findOrFail($id);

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
                        'stok' => 'Stok '.$obat->nama_obat.' tidak mencukupi (tersedia '.$obat->stok.').',
                    ]);
                }

                $stokSebelum = $obat->stok;
                $stokSesudah = $stokSebelum - $jumlah;

                $obat->update(['stok' => $stokSesudah]);

                RiwayatStokObat::create([
                    'obat_id' => $obat->id,
                    'pengguna_id' => Auth::id(),
                    'jenis_perubahan' => JenisPerubahanStok::Keluar->value,
                    'jumlah' => $jumlah,
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSesudah,
                    'keterangan' => 'Dispensing resep #'.$resep->id,
                ]);
            }

            $resep->update(['status_resep' => StatusResep::Diserahkan->value]);

            return $resep;
        });

        LogAktivitas::catat(
            'resep_diserahkan',
            'Menyerahkan obat untuk resep #'.$resep->id.' dan memperbarui stok.'
        );

        return back()->with('success', 'Obat berhasil diserahkan dan stok telah diperbarui.');
    }

    /**
     * Membatalkan resep yang belum diserahkan.
     */
    public function batalkan($id)
    {
        $resep = Resep::findOrFail($id);
        $statusSekarang = StatusResep::tryFrom($resep->status_resep);

        if (! $statusSekarang || ! $statusSekarang->bolehBerubahKe(StatusResep::Dibatalkan->value)) {
            return back()->with('error', 'Resep ini tidak dapat dibatalkan pada status saat ini.');
        }

        $resep->update(['status_resep' => StatusResep::Dibatalkan->value]);

        LogAktivitas::catat(
            'resep_dibatalkan',
            'Membatalkan resep #'.$resep->id.'.'
        );

        return back()->with('success', 'Resep berhasil dibatalkan.');
    }
}
