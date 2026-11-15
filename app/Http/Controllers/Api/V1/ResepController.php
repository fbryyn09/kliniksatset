<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StatusResep;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ResepResource;
use App\Models\Dokter;
use App\Models\Kunjungan;
use App\Models\LogAktivitas;
use App\Models\Resep;
use App\Services\ResepService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ResepController extends Controller
{
    public function __construct(private readonly ResepService $resepService) {}

    /**
     * Daftar resep milik dokter yang sedang login.
     */
    public function index(Request $request): JsonResponse
    {
        $dokter = $this->dokterPengguna($request);

        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(StatusResep::values())],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $resep = Resep::with(['kunjungan.pasien', 'dokter.pengguna', 'detailResep.obat'])
            ->where('dokter_id', $dokter->id)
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

        return ApiResponse::paginasi($resep, ResepResource::class, 'Daftar resep berhasil diambil.');
    }

    /**
     * Membuat resep untuk kunjungan milik dokter.
     */
    public function store(Request $request, Kunjungan $kunjungan): JsonResponse
    {
        $dokter = $this->dokterPengguna($request);

        $kunjungan = Kunjungan::where('dokter_id', $dokter->id)
            ->whereKey($kunjungan->id)
            ->firstOrFail();

        $validated = $request->validate([
            'catatan_resep' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.obat_id' => ['required', 'integer', 'exists:obat,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.dosis' => ['required', 'string', 'max:100'],
            'items.*.aturan_pakai' => ['required', 'string', 'max:255'],
            'items.*.catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $resep = $this->resepService->buat($kunjungan, $dokter, $validated);

        LogAktivitas::catat(
            'resep_dibuat',
            'Membuat resep untuk kunjungan #'.$kunjungan->id.' dengan '
                .count($validated['items']).' item obat melalui API.',
            'berhasil',
            $request->user()
        );

        return ApiResponse::sukses(
            (new ResepResource($resep))->resolve($request),
            'Resep berhasil dibuat dan diteruskan ke farmasi.',
            201
        );
    }

    /**
     * Detail resep milik dokter.
     */
    public function show(Request $request, Resep $resep): JsonResponse
    {
        $dokter = $this->dokterPengguna($request);

        $resep = Resep::with(['kunjungan.pasien', 'dokter.pengguna', 'detailResep.obat'])
            ->where('dokter_id', $dokter->id)
            ->whereKey($resep->id)
            ->firstOrFail();

        return ApiResponse::sukses(
            (new ResepResource($resep))->resolve($request),
            'Detail resep berhasil diambil.'
        );
    }

    private function dokterPengguna(Request $request): Dokter
    {
        return Dokter::where('pengguna_id', $request->user()->id)->firstOrFail();
    }
}
