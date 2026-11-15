<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StatusResep;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ResepResource;
use App\Models\LogAktivitas;
use App\Models\Resep;
use App\Services\DispensingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FarmasiController extends Controller
{
    public function __construct(private readonly DispensingService $dispensingService) {}

    /**
     * Daftar resep yang masuk ke farmasi.
     */
    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(StatusResep::values())],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $resep = Resep::with(['kunjungan.pasien', 'dokter.pengguna', 'detailResep.obat'])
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
            ->paginate((int) ($filter['per_page'] ?? 10))
            ->withQueryString();

        $ringkasan = [
            'menunggu' => Resep::where('status_resep', StatusResep::Menunggu->value)->count(),
            'disiapkan' => Resep::where('status_resep', StatusResep::Disiapkan->value)->count(),
            'diserahkan' => Resep::where('status_resep', StatusResep::Diserahkan->value)->count(),
            'dibatalkan' => Resep::where('status_resep', StatusResep::Dibatalkan->value)->count(),
        ];

        return response()->json([
            'success' => true,
            'message' => 'Daftar resep farmasi berhasil diambil.',
            'data' => ResepResource::collection(collect($resep->items()))->resolve(),
            'meta' => [
                'current_page' => $resep->currentPage(),
                'per_page' => $resep->perPage(),
                'last_page' => $resep->lastPage(),
                'total' => $resep->total(),
                'from' => $resep->firstItem(),
                'to' => $resep->lastItem(),
                'ringkasan' => $ringkasan,
            ],
        ]);
    }

    /**
     * Detail resep dan tindakan farmasi.
     */
    public function show(Request $request, Resep $resep): JsonResponse
    {
        $resep->load([
            'kunjungan.pasien',
            'kunjungan.dokter.pengguna',
            'dokter.pengguna',
            'detailResep.obat',
        ]);

        return ApiResponse::sukses(
            (new ResepResource($resep))->resolve($request),
            'Detail resep berhasil diambil.'
        );
    }

    /**
     * Menandai resep sedang disiapkan.
     */
    public function siapkan(Request $request, Resep $resep): JsonResponse
    {
        $resep = $this->dispensingService->siapkan($resep);

        LogAktivitas::catat(
            'resep_disiapkan',
            'Menandai resep #'.$resep->id.' sedang disiapkan melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new ResepResource($resep->load(['kunjungan.pasien', 'detailResep.obat'])))->resolve($request),
            'Resep ditandai sedang disiapkan.'
        );
    }

    /**
     * Menyerahkan obat dan mengurangi stok.
     */
    public function serahkan(Request $request, Resep $resep): JsonResponse
    {
        $resep = $this->dispensingService->serahkan($resep, $request->user()->id);

        LogAktivitas::catat(
            'resep_diserahkan',
            'Menyerahkan obat untuk resep #'.$resep->id.' dan memperbarui stok melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new ResepResource($resep))->resolve($request),
            'Obat berhasil diserahkan dan stok telah diperbarui.'
        );
    }

    /**
     * Membatalkan resep yang belum diserahkan.
     */
    public function batalkan(Request $request, Resep $resep): JsonResponse
    {
        $resep = $this->dispensingService->batalkan($resep);

        LogAktivitas::catat(
            'resep_dibatalkan',
            'Membatalkan resep #'.$resep->id.' melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new ResepResource($resep->load(['kunjungan.pasien', 'detailResep.obat'])))->resolve($request),
            'Resep berhasil dibatalkan.'
        );
    }
}
