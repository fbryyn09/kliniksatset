<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\JenisPerubahanStok;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ObatResource;
use App\Http\Resources\V1\RiwayatStokObatResource;
use App\Models\LogAktivitas;
use App\Models\Obat;
use App\Services\ObatService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ObatController extends Controller
{
    public function __construct(private readonly ObatService $obatService) {}

    /**
     * Daftar obat dan stok.
     */
    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
            'menipis' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $obat = Obat::query()
            ->when($filter['q'] ?? null, function ($query, $q) {
                $query->where(function ($subQuery) use ($q) {
                    $subQuery->where('nama_obat', 'like', "%{$q}%")
                        ->orWhere('kode_obat', 'like', "%{$q}%");
                });
            })
            ->when(($filter['status'] ?? null) === 'aktif', fn ($query) => $query->where('status_aktif', true))
            ->when(($filter['status'] ?? null) === 'nonaktif', fn ($query) => $query->where('status_aktif', false))
            ->when(
                (bool) ($filter['menipis'] ?? false),
                fn ($query) => $query->whereColumn('stok', '<=', 'stok_minimum')
            )
            ->orderBy('nama_obat')
            ->paginate((int) ($filter['per_page'] ?? 10))
            ->withQueryString();

        return ApiResponse::paginasi($obat, ObatResource::class, 'Daftar obat berhasil diambil.');
    }

    /**
     * Menyimpan obat baru beserta stok awal.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $this->validated($request);

        $obat = $this->obatService->buat($validated, $request->user()->id);

        LogAktivitas::catat(
            'obat_dibuat',
            'Menambahkan obat '.$obat->nama_obat.' ('.$obat->kode_obat.') melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new ObatResource($obat))->resolve($request),
            'Data obat berhasil ditambahkan.',
            201
        );
    }

    /**
     * Detail obat dan riwayat stok.
     */
    public function show(Request $request, Obat $obat): JsonResponse
    {
        $obat->load([
            'riwayatStok' => fn ($query) => $query->with('pengguna')->latest(),
        ]);

        return ApiResponse::sukses(
            (new ObatResource($obat))->resolve($request),
            'Detail obat berhasil diambil.'
        );
    }

    /**
     * Memperbarui data obat.
     */
    public function update(Request $request, Obat $obat): JsonResponse
    {
        $validated = $this->validated($request, $obat);

        $this->obatService->perbarui($obat, $validated);

        LogAktivitas::catat(
            'obat_diperbarui',
            'Memperbarui data obat '.$obat->nama_obat.' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new ObatResource($obat->refresh()))->resolve($request),
            'Data obat berhasil diperbarui.'
        );
    }

    /**
     * Mengubah status aktif obat.
     */
    public function updateStatus(Request $request, Obat $obat): JsonResponse
    {
        $obat->update(['status_aktif' => ! $obat->status_aktif]);

        LogAktivitas::catat(
            'obat_status',
            'Mengubah status obat '.$obat->nama_obat.' menjadi '
                .($obat->status_aktif ? 'aktif' : 'nonaktif').'.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new ObatResource($obat->refresh()))->resolve($request),
            'Status obat berhasil diubah menjadi '.($obat->status_aktif ? 'aktif' : 'nonaktif').'.'
        );
    }

    /**
     * Menghapus obat yang belum pernah dipakai pada resep.
     */
    public function destroy(Request $request, Obat $obat): JsonResponse
    {
        if ($obat->detailResep()->exists()) {
            return ApiResponse::gagal(
                'Obat tidak dapat dihapus karena sudah digunakan pada resep. Nonaktifkan obat ini sebagai gantinya.',
                [],
                422
            );
        }

        $namaObat = $obat->nama_obat;
        $kodeObat = $obat->kode_obat;

        $this->obatService->hapus($obat);

        LogAktivitas::catat(
            'obat_dihapus',
            'Menghapus obat '.$namaObat.' ('.$kodeObat.') melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(null, 'Data obat berhasil dihapus.');
    }

    /**
     * Mencatat mutasi stok masuk atau keluar.
     */
    public function tambahStok(Request $request, Obat $obat): JsonResponse
    {
        $validated = $request->validate([
            'jenis_perubahan' => ['required', Rule::in([
                JenisPerubahanStok::Masuk->value,
                JenisPerubahanStok::Keluar->value,
            ])],
            'jumlah' => ['required', 'integer', 'min:1'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $obat = $this->obatService->tambahStok($obat, $validated, $request->user()->id);

        LogAktivitas::catat(
            'stok_obat',
            'Mencatat mutasi stok '.$validated['jenis_perubahan'].' sebanyak '
                .$validated['jumlah'].' untuk obat '.$obat->nama_obat.' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new ObatResource($obat))->resolve($request),
            'Mutasi stok obat berhasil dicatat.'
        );
    }

    /**
     * Riwayat mutasi stok obat.
     */
    public function riwayatStok(Request $request, Obat $obat): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 20);

        $riwayat = $obat->riwayatStok()
            ->with('pengguna')
            ->latest()
            ->paginate($perPage);

        return ApiResponse::paginasi(
            $riwayat,
            RiwayatStokObatResource::class,
            'Riwayat stok obat berhasil diambil.'
        );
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
