<?php

namespace App\Http\Controllers;

use App\Enums\JenisPerubahanStok;
use App\Models\LogAktivitas;
use App\Models\Obat;
use App\Models\RiwayatStokObat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ObatController extends Controller
{
    /**
     * Daftar obat beserta filter stok.
     */
    public function index(Request $request)
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
            'menipis' => ['nullable', 'boolean'],
        ]);

        $obat = Obat::query()
            ->when($filter['q'] ?? null, function ($query, $q) {
                $query->where(function ($subQuery) use ($q) {
                    $subQuery->where('nama_obat', 'like', "%{$q}%")
                        ->orWhere('kode_obat', 'like', "%{$q}%");
                });
            })
            ->when(
                ($filter['status'] ?? null) === 'aktif',
                fn ($query) => $query->where('status_aktif', true)
            )
            ->when(
                ($filter['status'] ?? null) === 'nonaktif',
                fn ($query) => $query->where('status_aktif', false)
            )
            ->when(
                (bool) ($filter['menipis'] ?? false),
                fn ($query) => $query->whereColumn('stok', '<=', 'stok_minimum')
            )
            ->orderBy('nama_obat')
            ->paginate(10)
            ->withQueryString();

        $ringkasan = [
            'total' => Obat::count(),
            'aktif' => Obat::where('status_aktif', true)->count(),
            'menipis' => Obat::where('status_aktif', true)
                ->whereColumn('stok', '<=', 'stok_minimum')
                ->count(),
        ];

        return view('farmasi.obat.index', compact('obat', 'filter', 'ringkasan'));
    }

    /**
     * Formulir tambah obat.
     */
    public function create()
    {
        return view('farmasi.obat.create');
    }

    /**
     * Menyimpan obat baru beserta stok awal.
     */
    public function store(Request $request)
    {
        $validated = $this->validated($request);

        $obat = DB::transaction(function () use ($validated) {
            $obat = Obat::create($validated);

            if ($obat->stok > 0) {
                RiwayatStokObat::create([
                    'obat_id' => $obat->id,
                    'pengguna_id' => Auth::id(),
                    'jenis_perubahan' => JenisPerubahanStok::Masuk->value,
                    'jumlah' => $obat->stok,
                    'stok_sebelum' => 0,
                    'stok_sesudah' => $obat->stok,
                    'keterangan' => 'Stok awal obat',
                ]);
            }

            return $obat;
        });

        LogAktivitas::catat(
            'obat_dibuat',
            'Menambahkan obat '.$obat->nama_obat.' ('.$obat->kode_obat.').'
        );

        return redirect()
            ->route('obat.show', $obat->id)
            ->with('success', 'Data obat berhasil ditambahkan.');
    }

    /**
     * Detail obat dan riwayat stok.
     */
    public function show($id)
    {
        $obat = Obat::with([
            'riwayatStok' => fn ($query) => $query->with('pengguna')->latest(),
        ])->findOrFail($id);

        return view('farmasi.obat.show', compact('obat'));
    }

    /**
     * Formulir edit obat.
     */
    public function edit($id)
    {
        $obat = Obat::findOrFail($id);

        return view('farmasi.obat.edit', compact('obat'));
    }

    /**
     * Memperbarui data obat. Perubahan stok dilakukan melalui mutasi stok.
     */
    public function update(Request $request, $id)
    {
        $obat = Obat::findOrFail($id);
        $validated = $this->validated($request, $obat);

        unset($validated['stok']);

        $obat->update($validated);

        LogAktivitas::catat(
            'obat_diperbarui',
            'Memperbarui data obat '.$obat->nama_obat.' ('.$obat->kode_obat.').'
        );

        return redirect()
            ->route('obat.show', $obat->id)
            ->with('success', 'Data obat berhasil diperbarui.');
    }

    /**
     * Mengubah status aktif obat.
     */
    public function updateStatus($id)
    {
        $obat = Obat::findOrFail($id);
        $obat->update(['status_aktif' => ! $obat->status_aktif]);

        LogAktivitas::catat(
            'obat_status',
            'Mengubah status obat '.$obat->nama_obat.' menjadi '
                .($obat->status_aktif ? 'aktif' : 'nonaktif').'.'
        );

        return back()->with(
            'success',
            'Status obat berhasil diubah menjadi '.($obat->status_aktif ? 'aktif' : 'nonaktif').'.'
        );
    }

    /**
     * Menghapus obat yang belum pernah digunakan pada resep.
     */
    public function destroy($id)
    {
        $obat = Obat::findOrFail($id);

        if ($obat->detailResep()->exists()) {
            return back()->with(
                'error',
                'Obat tidak dapat dihapus karena sudah digunakan pada resep. Nonaktifkan obat ini sebagai gantinya.'
            );
        }

        $namaObat = $obat->nama_obat;
        $kodeObat = $obat->kode_obat;

        $obat->delete();

        LogAktivitas::catat(
            'obat_dihapus',
            'Menghapus obat '.$namaObat.' ('.$kodeObat.').'
        );

        return redirect()
            ->route('obat.index')
            ->with('success', 'Data obat berhasil dihapus.');
    }

    /**
     * Mencatat mutasi stok masuk atau keluar.
     */
    public function tambahStok(Request $request, $id)
    {
        $validated = $request->validate([
            'jenis_perubahan' => ['required', Rule::in([
                JenisPerubahanStok::Masuk->value,
                JenisPerubahanStok::Keluar->value,
            ])],
            'jumlah' => ['required', 'integer', 'min:1'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $obat = DB::transaction(function () use ($validated, $id) {
            $obat = Obat::lockForUpdate()->findOrFail($id);
            $jenis = JenisPerubahanStok::from($validated['jenis_perubahan']);
            $jumlah = (int) $validated['jumlah'];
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
                'pengguna_id' => Auth::id(),
                'jenis_perubahan' => $jenis->value,
                'jumlah' => $jumlah,
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokSesudah,
                'keterangan' => $validated['keterangan'] ?? null,
            ]);

            return $obat;
        });

        LogAktivitas::catat(
            'stok_obat',
            'Mencatat mutasi stok '.$validated['jenis_perubahan'].' sebanyak '
                .$validated['jumlah'].' untuk obat '.$obat->nama_obat.'.'
        );

        return back()->with('success', 'Mutasi stok obat berhasil dicatat.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Obat $obat = null): array
    {
        return $request->validate([
            'kode_obat' => [
                'required',
                'string',
                'max:50',
                Rule::unique('obat', 'kode_obat')->ignore($obat?->id),
            ],
            'nama_obat' => ['required', 'string', 'max:255'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'satuan' => ['required', 'string', 'max:50'],
            'stok' => ['nullable', 'integer', 'min:0'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'tanggal_kedaluwarsa' => ['nullable', 'date'],
            'status_aktif' => ['nullable', 'boolean'],
        ]);
    }
}
